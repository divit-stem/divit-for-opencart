<?php
// Heading
$_['heading_title']            = 'FPS by divit';

// Text
$_['text_extension']           = '擴展';
$_['text_success']             = '成功：你已修改divit付款設定！';
$_['text_edit']                = '編輯FPS by divit';
$_['text_divit']               = '<a href="https://www.divit.com.hk" target="_blank"><img src="view/image/payment/divit.png" alt="FPS by divit" title="FPS by divit" style="border: 1px solid #EEEEEE;" /></a>';
$_['text_sandbox']             = '沙盒（測試環境）';
$_['text_live']                = '正式（生產環境）';
$_['text_offsite']             = 'FPS by divit屬於站外跳轉付款方式：顧客會跳轉至divit以轉數快付款，完成後返回你的商店。付款以已簽署的系統通知（webhook）確認。';
$_['text_refund_note']         = '退款須於divit商戶後台（Merchant Portal）處理，並非在OpenCart內進行。';

// Entry
$_['entry_merchant_id']        = 'divit商戶ID';
$_['entry_api_key']            = 'API密鑰';
$_['entry_webhook_secret']     = 'Webhook密鑰';
$_['entry_environment']        = '環境';
$_['entry_order_status']       = '付款成功後訂單狀態';
$_['entry_status']             = '狀態';
$_['entry_geo_zone']           = '地理區域';
$_['entry_sort_order']         = '排序';
$_['entry_webhook_url']        = 'Webhook網址（事件通知）';
$_['entry_callback_url']       = '返回網址（顧客）';

// Help
$_['help_merchant_id']         = '你的divit商戶ID（merchantID），可於divit商戶後台查閱。';
$_['help_api_key']             = 'divit DirectPay API密鑰，會以「api-key」請求header傳送。';
$_['help_webhook_secret']      = '用於驗證來自divit的X-DIVIT-SIGNATURE header的共享密鑰。';
$_['help_order_status']        = 'divit確認付款（webhook eventId 2001）後套用的訂單狀態，預設為「處理中」（Processing）。';
$_['help_webhook_url']         = '每張訂單都會自動傳送給divit，毋須手動設定，僅供參考。';
$_['help_callback_url']        = '顧客付款後（成功／失敗）返回的網址，會自動傳送。';

// Button
$_['button_save']              = '儲存';
$_['button_back']              = '返回';

// Error
$_['error_permission']         = '警告：你沒有權限修改divit付款設定！';
