<?php

use Illuminate\Support\Facades\Route;
use SpringEdge\Laravel\Http\WebhookController;

Route::middleware(config('springedge.webhooks.middleware', []))->group(function () {
    Route::post(config('springedge.webhooks.whatsapp_path', 'springedge/whatsapp/webhook'), [WebhookController::class, 'whatsapp'])
        ->name('springedge.whatsapp.webhook');
    Route::get(config('springedge.webhooks.sms_path', 'springedge/sms/delivery'), [WebhookController::class, 'smsDelivery'])
        ->name('springedge.sms.delivery');
});
