<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API key
    |--------------------------------------------------------------------------
    | From the SpringEdge panel: Developers > API Keys. One key works for SMS
    | and, once WhatsApp is turned on for your account, for WhatsApp too.
    */
    'api_key' => env('SPRINGEDGE_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | SMS
    |--------------------------------------------------------------------------
    | The default sender ID (DLT header). Every SMS text must match one of the
    | DLT-approved templates of that sender.
    */
    'sender' => env('SPRINGEDGE_SENDER'),

    /*
    |--------------------------------------------------------------------------
    | WhatsApp
    |--------------------------------------------------------------------------
    | Phone number ID and WABA ID: SpringEdge panel > WhatsApp > Connections.
    | Only needed if you send WhatsApp messages.
    */
    'whatsapp' => [
        'phone_number_id' => env('SPRINGEDGE_WHATSAPP_PHONE_NUMBER_ID'),
        'waba_id' => env('SPRINGEDGE_WHATSAPP_WABA_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Requests
    |--------------------------------------------------------------------------
    */
    'timeout_ms' => (int) env('SPRINGEDGE_TIMEOUT_MS', 30000),
    'max_retries' => (int) env('SPRINGEDGE_MAX_RETRIES', 2), // retries after HTTP 429 only

    // Leave empty to use the SpringEdge API. Set them only for a proxy or a test server.
    'sms_base_url' => env('SPRINGEDGE_SMS_BASE_URL'),
    'whatsapp_base_url' => env('SPRINGEDGE_WHATSAPP_BASE_URL'),

    /*
    |--------------------------------------------------------------------------
    | Webhooks (off by default)
    |--------------------------------------------------------------------------
    | When enabled, the package registers two routes (outside the "web"
    | middleware group, so no CSRF token is needed):
    |
    |  POST /{whatsapp_path}  WhatsApp messages and delivery updates. The
    |                         X-Hub-Signature-256 header is checked with
    |                         whatsapp_secret (SpringEdge panel > WhatsApp API >
    |                         Webhook settings). Fires WhatsAppMessageReceived
    |                         and WhatsAppStatusUpdated.
    |  GET  /{sms_path}       SMS delivery reports for messages sent with a
    |                         callback URL. Fires SmsDeliveryReportReceived.
    |                         If sms_token is set, the request must carry
    |                         ?token=<sms_token> (use SpringEdge::smsCallbackUrl()).
    */
    'webhooks' => [
        'enabled' => (bool) env('SPRINGEDGE_WEBHOOKS_ENABLED', false),
        'whatsapp_path' => env('SPRINGEDGE_WHATSAPP_WEBHOOK_PATH', 'springedge/whatsapp/webhook'),
        'whatsapp_secret' => env('SPRINGEDGE_WHATSAPP_WEBHOOK_SECRET'),
        'sms_path' => env('SPRINGEDGE_SMS_DELIVERY_PATH', 'springedge/sms/delivery'),
        'sms_token' => env('SPRINGEDGE_SMS_DELIVERY_TOKEN'),
        'middleware' => [],
    ],

];
