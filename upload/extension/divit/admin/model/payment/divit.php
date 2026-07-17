<?php
namespace Opencart\Admin\Model\Extension\Divit\Payment;

/**
 * FPS by divit — Admin model (OpenCart 4.0.2.0)
 *
 * Owns the `divit_transaction` table used to map an OpenCart order to the
 * divit order id / token created during checkout.
 */
class Divit extends \Opencart\System\Engine\Model {
	/**
	 * Create the mapping table on install.
	 */
	public function install(): void {
		$this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "divit_transaction` (
				`divit_transaction_id` INT(11) NOT NULL AUTO_INCREMENT,
				`order_id` INT(11) NOT NULL,
				`divit_order_id` VARCHAR(191) NOT NULL DEFAULT '',
				`token` VARCHAR(512) NOT NULL DEFAULT '',
				`environment` VARCHAR(16) NOT NULL DEFAULT 'sandbox',
				`date_added` DATETIME NOT NULL,
				`date_modified` DATETIME NOT NULL,
				PRIMARY KEY (`divit_transaction_id`),
				KEY `order_id` (`order_id`),
				KEY `divit_order_id` (`divit_order_id`)
			) ENGINE=InnoDB DEFAULT COLLATE=utf8mb4_general_ci;
		");
	}

	/**
	 * Drop the mapping table on uninstall.
	 */
	public function uninstall(): void {
		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "divit_transaction`;");
	}
}
