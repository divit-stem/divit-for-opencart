<?php
namespace Opencart\Catalog\Model\Extension\Divit\Payment;

/**
 * FPS by divit — Catalog model (OpenCart 4.0.2.0)
 *
 * Read/write helpers for the divit_transaction mapping table that links an
 * OpenCart order to its divit order id / token.
 */
class Divit extends \Opencart\System\Engine\Model {
	/**
	 * Payment methods offered at checkout. OpenCart 4's core checkout
	 * `payment_method` model calls getMethods() on the extension MODEL
	 * (not the controller), so it must live here.
	 */
	public function getMethods(array $address = []): array {
		$this->load->language('extension/divit/payment/divit');

		// divit is FPS (Hong Kong) and does not support recurring/subscriptions.
		if ($this->cart->hasSubscription()) {
			return [];
		}

		// Optional geo-zone gating.
		$status = true;

		if ($this->config->get('payment_divit_geo_zone_id')) {
			$query = $this->db->query("
				SELECT `geo_zone_id`
				FROM `" . DB_PREFIX . "zone_to_geo_zone`
				WHERE `geo_zone_id` = '" . (int)$this->config->get('payment_divit_geo_zone_id') . "'
				  AND `country_id`  = '" . (int)($address['country_id'] ?? 0) . "'
				  AND (`zone_id` = '" . (int)($address['zone_id'] ?? 0) . "' OR `zone_id` = '0')
			");

			$status = (bool)$query->num_rows;
		}

		$method_data = [];

		if ($status) {
			$option_data['divit'] = [
				'code' => 'divit.divit',
				'name' => $this->language->get('heading_title')
			];

			$method_data = [
				'code'       => 'divit',
				'name'       => $this->language->get('heading_title'),
				'option'     => $option_data,
				'sort_order' => (int)$this->config->get('payment_divit_sort_order')
			];
		}

		return $method_data;
	}

	/**
	 * Record a new divit transaction for an OpenCart order.
	 */
	public function addTransaction(int $order_id, string $divit_order_id, string $token, string $environment): void {
		$this->db->query("
			INSERT INTO `" . DB_PREFIX . "divit_transaction`
				SET `order_id`      = '" . (int)$order_id . "',
				    `divit_order_id`= '" . $this->db->escape($divit_order_id) . "',
				    `token`         = '" . $this->db->escape($token) . "',
				    `environment`   = '" . $this->db->escape($environment) . "',
				    `date_added`    = NOW(),
				    `date_modified` = NOW()
		");
	}

	/**
	 * Whether confirm() saved this divit order id for this OpenCart order.
	 * An order can have several rows if the shopper confirmed more than once.
	 */
	public function hasDivitOrderId(int $order_id, string $divit_order_id): bool {
		if ($divit_order_id === '') {
			return false;
		}

		$query = $this->db->query("
			SELECT 1 FROM `" . DB_PREFIX . "divit_transaction`
			WHERE `order_id` = '" . (int)$order_id . "'
			  AND `divit_order_id` = '" . $this->db->escape($divit_order_id) . "'
			LIMIT 1
		");

		return (bool)$query->num_rows;
	}

	/**
	 * Fetch the most recent divit transaction row for an OpenCart order.
	 */
	public function getTransaction(int $order_id): array {
		$query = $this->db->query("
			SELECT * FROM `" . DB_PREFIX . "divit_transaction`
			WHERE `order_id` = '" . (int)$order_id . "'
			ORDER BY `divit_transaction_id` DESC
			LIMIT 1
		");

		return $query->row;
	}
}
