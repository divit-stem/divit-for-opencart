<?php
// Heading
$_['heading_title']            = 'FPS by divit';

// Text
$_['text_extension']           = 'Extensions';
$_['text_success']             = 'Success: You have modified divit payment settings.';
$_['text_edit']                = 'Edit FPS by divit';
$_['text_divit']               = '<a href="https://www.divit.com.hk" target="_blank"><img src="view/image/payment/divit.png" alt="FPS by divit" title="FPS by divit" style="border: 1px solid #EEEEEE;" /></a>';
$_['text_sandbox']             = 'Sandbox (test)';
$_['text_live']                = 'Live (production)';
$_['text_offsite']             = 'FPS by divit is an offsite-redirect method: the shopper is sent to divit to pay by FPS, then returned to your store. Payment is confirmed by a signed webhook.';
$_['text_refund_note']         = 'Refunds are performed in the divit Merchant Portal, NOT in OpenCart.';

// Entry
$_['entry_merchant_id']        = 'divit Merchant ID';
$_['entry_api_key']            = 'API Key';
$_['entry_webhook_secret']     = 'Webhook Secret';
$_['entry_environment']        = 'Environment';
$_['entry_order_status']       = 'Order Status on Success';
$_['entry_status']             = 'Status';
$_['entry_geo_zone']           = 'Geo Zone';
$_['entry_sort_order']         = 'Sort Order';
$_['entry_webhook_url']        = 'Webhook URL (events)';
$_['entry_callback_url']       = 'Return URL (shopper)';

// Help
$_['help_merchant_id']         = 'Your divit merchant ID (merchantID), from the divit Merchant Portal.';
$_['help_api_key']             = 'The divit DirectPay API key, sent as the "api-key" request header.';
$_['help_webhook_secret']      = 'The shared secret used to verify the X-DIVIT-SIGNATURE header on incoming webhooks.';
$_['help_order_status']        = 'The order status applied when divit confirms payment (webhook eventId 2001). Defaults to Processing.';
$_['help_webhook_url']         = 'Sent to divit automatically on every order — no manual set-up needed. Shown for reference.';
$_['help_callback_url']        = 'Where the shopper is returned after paying (success / failure). Sent automatically.';

// Button
$_['button_save']              = 'Save';
$_['button_back']              = 'Back';

// Error
$_['error_permission']         = 'Warning: You do not have permission to modify divit payment settings.';
