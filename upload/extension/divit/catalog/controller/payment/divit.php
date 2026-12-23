<?php
namespace Opencart\Catalog\Controller\Extension\Divit\Payment;

/**
 * FPS by divit — Catalog controller (OpenCart 4.0.2.0)
 *
 * Offsite-redirect payment method for the Hong Kong FPS provider "divit"
 * (divit DirectPay). Flow:
 *
 *   1. getMethods()  registers "FPS by divit" at the checkout payment step.
 *   2. index()       renders the confirm button shown on the payment step.
 *   3. confirm()     creates the divit order (merchantRef = OpenCart order_id),
 *                    stores the divit order id, and returns the divit pay URL
 *                    for the browser to redirect to.
 *   4. webhook()     server-to-server: verifies X-DIVIT-SIGNATURE, checks the
 *                    notice is for a divit order confirm() saved for this
 *                    order, and on eventId==2001 marks the OpenCart order paid
 *                    only if the paid amount equals the order total in HKD.
 *   5. callback()    the shopper's browser return -> checkout success/failure.
 *
 * The exact divit contract mirrors the working divit Odoo plugin.
 *
 * NOTE: This is a PROTOTYPE — not yet tested on a live OpenCart install.
 */
class Divit extends \Opencart\System\Engine\Controller {
	/**
	 * Advertise the payment method to the checkout. Called by OpenCart's
	 * checkout/payment_method for every enabled payment extension.
	 */
	/**
	 * Render the confirm button shown in the checkout payment step.
	 */
	public function index(): string {
		$this->load->language('extension/divit/payment/divit');

		$data['text_instruction'] = $this->language->get('text_instruction');

		// Endpoint the confirm button posts to.
		$data['confirm'] = $this->url->link('extension/divit/payment/divit.confirm', 'language=' . $this->config->get('config_language'));

		return $this->load->view('extension/divit/payment/divit', $data);
	}

	/**
	 * Create the divit order and hand the browser the redirect URL.
	 * AJAX POST from the confirm button; returns JSON {redirect|error}.
	 */
	public function confirm(): void {
		$this->load->language('extension/divit/payment/divit');

		$json = [];

		// --- Guard: a live order + our payment method must be selected -----
		if (!isset($this->session->data['order_id'])) {
			$json['error'] = $this->language->get('error_order');
		}

		if (!isset($this->session->data['payment_method']['code']) || $this->session->data['payment_method']['code'] != 'divit.divit') {
			$json['error'] = $this->language->get('error_order');
		}

		if (!$json) {
			$order_id = (int)$this->session->data['order_id'];

			$this->load->model('checkout/order');
			$this->load->model('extension/divit/payment/divit');

			$order_info = $this->model_checkout_order->getOrder($order_id);

			if (!$order_info) {
				$json['error'] = $this->language->get('error_order');
			}
		}

		if (!$json) {
			$environment = $this->config->get('payment_divit_environment') ?: 'sandbox';

			// --- Endpoints per environment --------------------------------
			if ($environment === 'live') {
				$api_base = 'https://api.divit.com.hk';
				$pay_base = 'https://payment.divit.com.hk/paynow';
			} else {
				$api_base = 'https://sandbox-api.divit.dev';
				$pay_base = 'https://sandbox-payment.divit.dev/paynow';
			}

			// --- Amount in HKD cents (divit is HKD-only) ------------------
			$amount_cents = $this->orderAmountCents($order_info);

			// --- Line items ----------------------------------------------
			$order_products = $this->model_checkout_order->getProducts($order_id);

			$order_items = [];
			foreach ($order_products as $product) {
				$unit_hkd = $this->currency->convert($product['price'], $this->config->get('config_currency'), 'HKD');
				$sub_hkd  = $this->currency->convert($product['total'], $this->config->get('config_currency'), 'HKD');

				$order_items[] = [
					'itemType' => 'retail',
					'itemData' => [
						'productID'    => (string)($product['model'] ?: $product['product_id']),
						'productTitle' => mb_substr($product['name'], 0, 50),
						'qty'          => (int)$product['quantity'],
						'unitPrice'    => (int)round($unit_hkd * 100),
						'subtotal'     => (int)round($sub_hkd * 100)
					]
				];
			}

			// --- Callback / webhook URLs sent to divit -------------------
			// webhookEvents = signed server-to-server notification.
			// webhookSuccess/Failure = browser return targets.
			$webhook_url = $this->url->link('extension/divit/payment/divit.webhook', '', true);
			$success_url = $this->url->link('extension/divit/payment/divit.callback', 'result=success', true);
			$failure_url = $this->url->link('extension/divit/payment/divit.callback', 'result=failure', true);

			// --- Build the DirectPay payload (mirrors the Odoo plugin) ----
			$payload = [
				'order' => [
					'merchantID'     => $this->config->get('payment_divit_merchant_id'),
					'totalAmount'    => [
						'amount'   => $amount_cents,
						'currency' => 'HKD'
					],
					'merchantRef'    => (string)$order_id,
					'webhookSuccess' => $success_url,
					'webhookFailure' => $failure_url,
					'webhookEvents'  => $webhook_url,
					'language'       => 'en'
				],
				'customer' => [
					'email'     => $order_info['email'],
					'firstName' => $order_info['firstname'] ?: 'Customer',
					'lastName'  => $order_info['lastname'] ?: 'User',
					'country'   => $order_info['payment_iso_code_2'] ?: 'HK'
				]
			];

			if ($order_items) {
				$payload['order']['orderItems'] = $order_items;
			}

			// --- POST to divit -------------------------------------------
			$response = $this->sendDivitOrder($api_base . '/directpay/o/order', $payload);

			if ($response === null) {
				$json['error'] = $this->language->get('error_divit');
			}
		}

		// --- The order must still be the one divit was asked to collect ---
		// While the order is at status 0, OpenCart's checkout/confirm.confirm
		// rewrites it from the current cart. A request that lands while we wait
		// for divit could swap in a bigger cart after we read the total. Read it
		// again: if it changed, do not save this divit order, so a payment on it
		// is never applied (webhook() only accepts divit orders saved here).
		if (!$json) {
			$order_info = $this->model_checkout_order->getOrder($order_id);

			if (!$order_info || $this->orderAmountCents($order_info) !== $amount_cents) {
				$this->log->write('divit: order ' . $order_id . ' changed while the divit order was being created; not saved.');
				$json['error'] = $this->language->get('error_order');
			}
		}

		if (!$json) {
			$data = isset($response['data']) && is_array($response['data']) ? $response['data'] : [];

			// Prefer the fully-formed redirectURI; fall back to token.
			$redirect_url = $data['redirectURI'] ?? '';

			if (!$redirect_url && !empty($data['token'])) {
				$redirect_url = $pay_base . '?token=' . urlencode($data['token']);
			}

			if (!$redirect_url) {
				$json['error'] = $this->language->get('error_divit');
			} else {
				// Persist the divit order id / token against the OpenCart order.
				$divit_order_id = (string)($data['orderID'] ?? $data['orderId'] ?? $data['id'] ?? '');

				$this->model_extension_divit_payment_divit->addTransaction(
					$order_id,
					$divit_order_id,
					$data['token'] ?? '',
					$this->config->get('payment_divit_environment') ?: 'sandbox'
				);

				// Mark the order "pending payment" while the shopper is offsite.
				$this->model_checkout_order->addHistory(
					$order_id,
					(int)$this->config->get('config_order_status_id'),
					$this->language->get('text_awaiting'),
					false
				);

				$json['redirect'] = $redirect_url;
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Server-to-server webhook. divit -> store.
	 * Verifies X-DIVIT-SIGNATURE and that the notice is for a divit order saved
 * for this OpenCart order, then on eventId 2001 marks the order paid if the
 * paid amount equals the order total. A refused notice leaves the status as
 * it is and adds a note for the merchant.
	 */
	public function webhook(): void {
		// 1. RAW body (must be read before any parsing for HMAC to match).
		$raw_body = file_get_contents('php://input');

		// 2. Signature header. OpenCart exposes server vars via request->server.
		$signature_header = $this->request->server['HTTP_X_DIVIT_SIGNATURE'] ?? ($_SERVER['HTTP_X_DIVIT_SIGNATURE'] ?? '');

		if (!$this->verifySignature($signature_header, $raw_body)) {
			$this->response->addHeader('HTTP/1.1 403 Forbidden');
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode(['status' => 'forbidden']));
			return;
		}

		// 3. Parse the (now trusted) body.
		$data = json_decode($raw_body, true);

		if (!is_array($data)) {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput(json_encode(['status' => 'bad_request']));
			return;
		}

		$event_id       = (int)($data['event']['eventId'] ?? 0);
		$event_data     = $data['eventData'] ?? [];
		$merchant_ref   = $event_data['MerchantRef'] ?? ($event_data['merchantRef'] ?? '');
		$divit_order_id = (string)($event_data['orderID'] ?? ($event_data['OrderID'] ?? ''));

		$order_id = (int)$merchant_ref; // merchantRef IS the OpenCart order_id.

		if (!$order_id) {
			$this->response->addHeader('HTTP/1.1 400 Bad Request');
			$this->response->setOutput(json_encode(['status' => 'missing_reference']));
			return;
		}

		$this->load->model('checkout/order');
		$this->load->model('extension/divit/payment/divit');

		$order_info = $this->model_checkout_order->getOrder($order_id);

		if (!$order_info) {
			$this->response->addHeader('HTTP/1.1 404 Not Found');
			$this->response->setOutput(json_encode(['status' => 'order_not_found']));
			return;
		}

		// The notice must be for a divit order that confirm() created and saved
		// for this OpenCart order. Never take the id from the notice itself.
		if ($divit_order_id === '' || !$this->model_extension_divit_payment_divit->hasDivitOrderId($order_id, $divit_order_id)) {
			$this->refuseNotice($order_info, $divit_order_id, $event_id, 'it is not a divit payment request created for this order');
			return;
		}

		// eventId 2001 == paid.
		if ($event_id === 2001) {
			$success_status_id = (int)$this->config->get('payment_divit_order_status_id');

			// ...and for the full order total, in HKD.
			if (!$this->isOrderAmount($order_info, $event_data)) {
				$this->refuseNotice($order_info, $divit_order_id, $event_id, 'the paid amount is not the order total');
				return;
			}

			// Only advance if not already at/after the success status.
			if ((int)$order_info['order_status_id'] != $success_status_id) {
				$this->model_checkout_order->addHistory(
					$order_id,
					$success_status_id,
					'divit FPS payment confirmed. divit Order ID: ' . $divit_order_id,
					false
				);
			}
		} elseif (in_array($event_id, [4000, 4001], true)) {
			// Failed / cancelled -> OpenCart status 7 (Cancelled).
			$this->model_checkout_order->addHistory($order_id, 7, 'divit FPS payment failed/cancelled.', false);
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode(['status' => 'success']));
	}

	/**
	 * Shopper browser return from divit. Redirects to the OpenCart
	 * success or failure page. (Payment truth comes from webhook().)
	 */
	public function callback(): void {
		$result = $this->request->get['result'] ?? 'success';

		if ($result === 'success') {
			$this->response->redirect($this->url->link('checkout/success', 'language=' . $this->config->get('config_language'), true));
		} else {
			$this->response->redirect($this->url->link('checkout/failure', 'language=' . $this->config->get('config_language'), true));
		}
	}

	/**
	 * The order total in integer HKD cents, as sent to divit.
	 * $order_info['total'] is stored in the store default currency.
	 */
	private function orderAmountCents(array $order_info): int {
		$total_hkd = $this->currency->convert(
			$order_info['total'],
			$this->config->get('config_currency'),
			'HKD'
		);

		return (int)round($total_hkd * 100);
	}

	/**
	 * The notice amount (integer cents) and currency equal the order total.
	 */
	private function isOrderAmount(array $order_info, array $event_data): bool {
		$paid = null;

		foreach (['OrderAmount', 'orderAmount', 'totalAmount'] as $key) {
			if (isset($event_data[$key]) && is_array($event_data[$key])) {
				$paid = $event_data[$key];
				break;
			}
		}

		if (!$paid || !isset($paid['amount'], $paid['currency']) || !is_int($paid['amount'])) {
			return false;
		}

		return $paid['currency'] === 'HKD' && $paid['amount'] === $this->orderAmountCents($order_info);
	}

	/**
	 * A signed notice that is not applied. The order keeps its status; a note
	 * on the order tells the merchant, because money may have been paid.
	 */
	private function refuseNotice(array $order_info, string $divit_order_id, int $event_id, string $reason): void {
		$order_id = (int)$order_info['order_id'];

		$this->log->write('divit: notice ' . $event_id . ' for order ' . $order_id . ' (divit order ' . $divit_order_id . ') not applied: ' . $reason);

		if ((int)$order_info['order_status_id']) {
			$this->model_checkout_order->addHistory(
				$order_id,
				(int)$order_info['order_status_id'],
				'A divit notice (event ' . $event_id . ', divit order ' . ($divit_order_id ?: '-') . ') was not applied: ' . $reason . '. Please check with divit before you ship.',
				false
			);
		}

		$this->response->addHeader('HTTP/1.1 400 Bad Request');
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode(['status' => 'refused', 'reason' => $reason]));
	}

	/**
	 * Verify the X-DIVIT-SIGNATURE header.
	 * Header format: "t=<ts>,s1=<base64 HMAC-SHA256(secret, "<ts>.<rawbody>")>".
	 * IMPORTANT: split each k=v on the FIRST '=' only — the base64 s1 contains
	 * '=' padding characters.
	 */
	private function verifySignature(string $header, string $raw_body): bool {
		if ($header === '') {
			return false;
		}

		$secret = (string)$this->config->get('payment_divit_webhook_secret');
		if ($secret === '') {
			return false;
		}

		$timestamp = '';
		$received  = '';

		foreach (explode(',', $header) as $part) {
			$part = trim($part);
			$eq = strpos($part, '=');   // first '=' only
			if ($eq === false) {
				continue;
			}

			$key = substr($part, 0, $eq);
			$val = substr($part, $eq + 1);

			if ($key === 't') {
				$timestamp = $val;
			} elseif ($key === 's1') {
				$received = $val;
			}
		}

		if ($timestamp === '' || $received === '') {
			return false;
		}

		$signed_payload = $timestamp . '.' . $raw_body;
		$expected = base64_encode(hash_hmac('sha256', $signed_payload, $secret, true));

		return hash_equals($expected, $received);
	}

	/**
	 * POST a JSON payload to divit DirectPay via cURL.
	 * Returns the decoded array, or null on transport/HTTP failure.
	 */
	private function sendDivitOrder(string $url, array $payload): ?array {
		$api_key = (string)$this->config->get('payment_divit_api_key');
		$body    = json_encode($payload);

		$curl = curl_init();

		curl_setopt_array($curl, [
			CURLOPT_URL            => $url,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $body,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 15,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_HTTPHEADER     => [
				'api-key: ' . $api_key,
				'Content-Type: application/json',
				'Content-Length: ' . strlen($body)
			]
		]);

		$raw    = curl_exec($curl);
		$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
		$err    = curl_error($curl);

		curl_close($curl);

		if ($raw === false || $err) {
			$this->log->write('divit: cURL error creating order: ' . $err);
			return null;
		}

		if ($status < 200 || $status >= 300) {
			$this->log->write('divit: DirectPay HTTP ' . $status . ' body: ' . $raw);
			return null;
		}

		$decoded = json_decode($raw, true);

		if (!is_array($decoded)) {
			$this->log->write('divit: DirectPay non-JSON response: ' . $raw);
			return null;
		}

		return $decoded;
	}
}
