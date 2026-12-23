# FPS by divit — OpenCart payment extension

Offsite-redirect payment method that lets an OpenCart store accept **Hong Kong
FPS** payments through **divit** (divit DirectPay). The shopper is redirected to
divit to pay by FPS, then returned to the store; payment is confirmed by a
signed server-to-server webhook.

> Tested end-to-end against OpenCart **4.0.2.0** (Docker). As with any payment
> extension, run the full flow in the divit **sandbox** environment against your
> own store before going live.

- **Target:** OpenCart **4.0.2.0** (see *OpenCart 3.x differences* below).
- **Method type:** offsite redirect (no card data touches the store).
- **Currency:** HKD (divit is HKD-only; other store currencies are converted to
  HKD at the store's configured exchange rate).

---

## What it does

1. **Admin settings** — divit Merchant ID, API key, Webhook secret, Environment
   (sandbox/live), Status (enable/disable), and the order status applied on
   successful payment (default **Processing**). Standard OpenCart save/load.
2. **Checkout** — registers "FPS by divit" at the payment step. On confirm, the
   catalog controller creates the divit order (`merchantRef` = OpenCart
   `order_id`), stores the returned divit order id / token against the order,
   marks the order *pending payment*, and redirects the shopper to the divit
   pay URL.
3. **Webhook** — a public route verifies the `X-DIVIT-SIGNATURE` HMAC on the RAW
   body, checks the notice is for a divit order the extension created for that
   OpenCart order, and on `eventId == 2001` (paid) advances the order to the
   configured success status via `model_checkout_order->addHistory()`, but only
   if the paid amount equals the order total in HKD.
4. **Return** — the shopper's browser return lands on a callback route that
   redirects to the OpenCart success / failure page. Payment truth always comes
   from the signed webhook, never from the browser return.

---

## File layout

OpenCart **4.0.2.0** uses the self-contained `extension/<name>/…` layout (like core `extension/opencart/`).
Crucially, `getMethods()` lives in the **catalog model** — OC4's core `checkout/payment_method` model
calls it there, not on the controller. (An earlier draft used the OC3-style `catalog/controller/extension/divit/…`
paths with `getMethods()` in the controller; that installs cleanly but the payment method never appears at
checkout — caught only by a live install.)

```
install.json
upload/
  extension/divit/
    catalog/
      controller/payment/divit.php     # confirm / webhook / callback
      model/payment/divit.php          # getMethods + order <-> divit order id mapping
      language/{en-gb,zh-hk,zh-cn}/payment/divit.php
      view/template/payment/divit.twig
    admin/
      controller/payment/divit.php     # settings screen + save + install/uninstall
      model/payment/divit.php          # creates/drops divit_transaction table
      language/{en-gb,zh-hk,zh-cn}/payment/divit.php
      view/template/payment/divit.twig
```

Install by copying `upload/extension/divit/` into your OpenCart root's `extension/` folder. Route base is
`extension/divit/payment/divit`; settings live under the `payment_divit_*` keys.

## ✅ Validated on OpenCart 4.0.2.0 (2026-07-10)

Stood up a real OpenCart 4.0.2.0 (PHP 8.2 + MariaDB), installed + enabled this extension with sandbox
creds, and confirmed **FPS by divit appears at checkout** and the create-order call hits the live divit
sandbox (`code:0` + a real `sandbox-pay.divit.dev` redirect). The full *paid* callback (`2001`) additionally
needs a public webhook URL reaching the store.

---

## Install

1. **Zip** the extension so that `install.json` and `upload/` sit at the archive
   root: `cd plugins/opencart && zip -r divit.ocmod.zip install.json upload`.
2. In OpenCart admin: **Extensions → Installer → Upload** the zip.
3. **Extensions → Extensions → Payments**, find *FPS by divit*, click the blue
   **+** (install). This runs the controller's `install()` which creates the
   `oc_divit_transaction` mapping table.
4. Click the pencil (**Edit**) to open the settings.
5. Enter **Merchant ID**, **API key**, **Webhook secret**, choose
   **Environment = Sandbox** for testing, pick the **Order Status on Success**
   (default *Processing*), set **Status = Enabled**, **Save**.
6. Ensure your store is reachable over HTTPS from the public internet so divit
   can POST the webhook (a tunnel such as ngrok works for local testing).

The webhook and return URLs are shown (read-only) on the settings screen for
reference — they are sent to divit automatically on every order, so no manual
configuration is needed in the divit portal.

---

## Settings

| Setting | Key | Notes |
|---|---|---|
| divit Merchant ID | `payment_divit_merchant_id` | `merchantID` in the create-order body |
| API Key | `payment_divit_api_key` | sent as the `api-key` request header |
| Webhook Secret | `payment_divit_webhook_secret` | verifies `X-DIVIT-SIGNATURE` |
| Environment | `payment_divit_environment` | `sandbox` or `live` |
| Order Status on Success | `payment_divit_order_status_id` | applied on `eventId 2001` (default Processing) |
| Status | `payment_divit_status` | enable/disable the method |
| Geo Zone | `payment_divit_geo_zone_id` | optional gating |
| Sort Order | `payment_divit_sort_order` | position at checkout |

---

## The divit DirectPay flow (offsite redirect)

**Endpoints**

| | Sandbox | Live |
|---|---|---|
| Create order | `https://sandbox-api.divit.dev/directpay/o/order` | `https://api.divit.com.hk/directpay/o/order` |
| Pay page (token) | `https://sandbox-payment.divit.dev/paynow?token=…` | `https://payment.divit.com.hk/paynow?token=…` |

**Create order** — `POST {base}/directpay/o/order`
Headers: `api-key: <merchant api key>`, `Content-Type: application/json`
Body:

```json
{
  "order": {
    "merchantID": "<merchant id>",
    "totalAmount": { "amount": 12345, "currency": "HKD" },
    "merchantRef": "<opencart order id>",
    "webhookSuccess": "<browser return url>",
    "webhookFailure": "<browser return url>",
    "webhookEvents":  "<signed webhook url>",
    "language": "en",
    "orderItems": [
      { "itemType": "retail",
        "itemData": { "productID": "SKU", "productTitle": "…", "qty": 1, "unitPrice": 12345, "subtotal": 12345 } }
    ]
  },
  "customer": { "email": "…", "firstName": "…", "lastName": "…", "country": "HK" }
}
```

All money values are **integer cents**. `merchantRef` is the OpenCart `order_id`.

**Reply** — redirect the browser to `data.redirectURI`; if absent, use
`data.token` → `{pay_base}/paynow?token=<token>`.

**Webhook** (divit → store) — header
`X-DIVIT-SIGNATURE: t=<ts>,s1=<base64 HMAC-SHA256(webhookSecret, "<ts>.<raw body>")>`.
The controller:

- reads the **RAW** request body (before JSON parsing),
- splits each `k=v` pair on the **first `=` only** (the base64 `s1` contains `=`
  padding — splitting on every `=` would corrupt it),
- recomputes the HMAC and compares with `hash_equals()`,
- **only then** trusts the JSON: `{ "event": {"eventId": <int>}, "eventData": {"OrderID","MerchantRef","OrderAmount"} }`.
- refuses the notice unless `OrderID` is a divit order that `confirm()` saved for
  that OpenCart order (the id in the notice never overwrites the stored one),
- `eventId == 2001` → paid → order advanced to the configured success status,
  only if `OrderAmount` (integer cents, `HKD`) equals the order total in HKD.
  `4000` / `4001` → failed/cancelled → order set to Cancelled.
- A refused notice returns HTTP 400, leaves the order status as it is, and adds
  an order-history note asking the merchant to check with divit before shipping.

`confirm()` also reads the order total again after divit answers. If it changed
while the divit order was being created, it shows an error and does not save
that divit order, so no payment on it can be applied.

> **Store currency not HKD:** the webhook converts the order total to HKD at the
> store's current rate. If the rate changes between checkout and payment, a
> correct payment is refused and the merchant sees the note on the order.

## Changelog

- **1.0.1** — the webhook checks the paid amount against the order total and
  that the notice is for a divit order created for that order; `confirm()`
  re-checks the order total after creating the divit order. Upgrade: copy the
  new `upload/extension/divit` files over the old ones. No database change.
  Thanks to [kta1kri](https://github.com/kta1kri) for finding and reporting the issue.
- **1.0.0** — first release.

## Refunds

Refunds are performed in the **divit Merchant Portal** — **not** in OpenCart.
The admin settings screen states this.

---

## OpenCart 3.x differences

This extension targets OpenCart **4.0.2.0**. To port to 3.x:

- **No PHP namespaces.** 3.x controllers/models are plain classes named
  `ControllerExtensionPaymentDivit` / `ModelExtensionPaymentDivit`, each
  method returns/echoes as in 3.x conventions.
- **Route base is `extension/payment/divit`** (no vendor segment). File paths are
  `admin/controller/extension/payment/divit.php`, etc. — there is no
  `extension/<vendor>/…` directory level in 3.x.
- **Settings screen returns output** via `$this->response->setOutput($this->load->view('extension/payment/divit', $data))` and the save happens inside the same `index()` on POST (guarded by `validate()`), rather than a separate `save()` AJAX endpoint.
- **Method registration** uses `getMethod()` (singular) returning a single
  `method_data` array, not `getMethods()`.
- **Templates are `.tpl`** (not Twig) in older 3.x, or Twig in 3.0.3+; the Bootstrap markup differs (BS3/4 vs BS5 classes used here).
- **Install via ocmod** — 3.x uses `install.xml` (OCMOD) / the marketplace
  modification system; the `install.json` here is the 4.x manifest.
- The divit API contract, HMAC verification, cents amounts, and `eventId 2001`
  logic are **identical** across versions — only the OpenCart plumbing changes.

An `install.xml` OCMOD is **not required** for 4.0.2.0: the extension registers
purely through the file layout + the controller `install()`/`uninstall()` hooks,
so none is shipped.
