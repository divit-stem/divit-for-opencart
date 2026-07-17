<?php
namespace Opencart\Admin\Controller\Extension\Divit\Payment;

/**
 * FPS by divit — Admin controller (OpenCart 4.0.2.0)
 *
 * Offsite-redirect payment method for the Hong Kong FPS provider "divit"
 * (divit DirectPay). Handles the settings screen, the settings save, and
 * install/uninstall (creates the divit_transaction mapping table).
 *
 * Route base: extension/divit/payment/divit
 * Setting group key: payment_divit
 *
 * NOTE: This is a PROTOTYPE — not yet tested on a live OpenCart install.
 */
class Divit extends \Opencart\System\Engine\Controller {
	/**
	 * Render the settings form.
	 */
	public function index(): void {
		$this->load->language('extension/divit/payment/divit');

		$this->document->setTitle($this->language->get('heading_title'));

		// --- Breadcrumbs ---------------------------------------------------
		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/divit/payment/divit', 'user_token=' . $this->session->data['user_token'])
		];

		// --- Endpoints used by the AJAX form ------------------------------
		$data['save'] = $this->url->link('extension/divit/payment/divit.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');

		// --- Load current setting values ----------------------------------
		// Each field falls back to a sensible default when unset.
		$fields = [
			'payment_divit_merchant_id'     => '',
			'payment_divit_api_key'         => '',
			'payment_divit_webhook_secret'  => '',
			'payment_divit_environment'     => 'sandbox',
			'payment_divit_order_status_id' => 2,   // 2 = Processing (OpenCart default)
			'payment_divit_status'          => 0,
			'payment_divit_geo_zone_id'     => 0,
			'payment_divit_sort_order'      => 0,
		];

		foreach ($fields as $key => $default) {
			if (isset($this->request->post[$key])) {
				$data[$key] = $this->request->post[$key];
			} else {
				$value = $this->config->get($key);
				$data[$key] = ($value !== null && $value !== '') ? $value : $default;
			}
		}

		// --- The public webhook / callback URLs (shown for reference) ------
		// These are sent to divit automatically inside every create-order
		// request; the merchant does not have to configure them manually.
		$data['webhook_url']  = HTTP_CATALOG . 'index.php?route=extension/divit/payment/divit.webhook';
		$data['callback_url'] = HTTP_CATALOG . 'index.php?route=extension/divit/payment/divit.callback';

		// --- Dropdown data -------------------------------------------------
		$this->load->model('localisation/order_status');
		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		$this->load->model('localisation/geo_zone');
		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

		$data['header']      = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer']      = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/divit/payment/divit', $data));
	}

	/**
	 * Persist the settings (AJAX POST from the form).
	 */
	public function save(): void {
		$this->load->language('extension/divit/payment/divit');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/divit/payment/divit')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('payment_divit', $this->request->post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Called by OpenCart when the extension is installed / enabled.
	 * Creates the mapping table that links an OpenCart order to its divit
	 * order id + token.
	 */
	public function install(): void {
		if ($this->user->hasPermission('modify', 'extension/divit/payment/divit')) {
			$this->load->model('extension/divit/payment/divit');
			$this->model_extension_divit_payment_divit->install();
		}
	}

	/**
	 * Called by OpenCart when the extension is uninstalled.
	 */
	public function uninstall(): void {
		if ($this->user->hasPermission('modify', 'extension/divit/payment/divit')) {
			$this->load->model('extension/divit/payment/divit');
			$this->model_extension_divit_payment_divit->uninstall();
		}
	}
}
