<?php
// Heading
$_['heading_title']            = 'FPS by divit';

// Text
$_['text_extension']           = '扩展';
$_['text_success']             = '成功：您已修改divit付款设置！';
$_['text_edit']                = '编辑FPS by divit';
$_['text_divit']               = '<a href="https://www.divit.com.hk" target="_blank"><img src="view/image/payment/divit.png" alt="FPS by divit" title="FPS by divit" style="border: 1px solid #EEEEEE;" /></a>';
$_['text_sandbox']             = '沙盒（测试环境）';
$_['text_live']                = '正式（生产环境）';
$_['text_offsite']             = 'FPS by divit属于站外跳转付款方式：顾客会跳转至divit以转数快付款，完成后返回您的商店。付款以已签名的系统通知（webhook）确认。';
$_['text_refund_note']         = '退款须在divit商户后台（Merchant Portal）处理，而非在OpenCart内进行。';

// Entry
$_['entry_merchant_id']        = 'divit商户ID';
$_['entry_api_key']            = 'API密钥';
$_['entry_webhook_secret']     = 'Webhook密钥';
$_['entry_environment']        = '环境';
$_['entry_order_status']       = '付款成功后订单状态';
$_['entry_status']             = '状态';
$_['entry_geo_zone']           = '地理区域';
$_['entry_sort_order']         = '排序';
$_['entry_webhook_url']        = 'Webhook网址（事件通知）';
$_['entry_callback_url']       = '返回网址（顾客）';

// Help
$_['help_merchant_id']         = '您的divit商户ID（merchantID），可在divit商户后台查看。';
$_['help_api_key']             = 'divit DirectPay API密钥，将以「api-key」请求头发送。';
$_['help_webhook_secret']      = '用于验证来自divit的X-DIVIT-SIGNATURE请求头的共享密钥。';
$_['help_order_status']        = 'divit确认付款（webhook eventId 2001）后应用的订单状态，默认为「处理中」（Processing）。';
$_['help_webhook_url']         = '每笔订单都会自动发送给divit，无需手动设置，仅供参考。';
$_['help_callback_url']        = '顾客付款后（成功／失败）返回的网址，会自动发送。';

// Button
$_['button_save']              = '保存';
$_['button_back']              = '返回';

// Error
$_['error_permission']         = '警告：您没有权限修改divit付款设置！';
