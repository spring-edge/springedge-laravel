<?php

namespace SpringEdge\Laravel\Tests\Feature;

use Illuminate\Support\Facades\Event;
use SpringEdge\Laravel\Events\SmsDeliveryReportReceived;
use SpringEdge\Laravel\Events\WhatsAppMessageReceived;
use SpringEdge\Laravel\Events\WhatsAppStatusUpdated;
use SpringEdge\Laravel\Tests\TestCase;

class WebhookTest extends TestCase
{
    private function postSample(string $kind, ?string $signature = null)
    {
        $s = self::mockApi('GET', '/v1/__mock/webhook-sample?kind=' . $kind);

        return $this->call('POST', '/springedge/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature ?? $s['signature'],
        ], $s['body']);
    }

    public function test_signed_status_update_fires_an_event(): void
    {
        Event::fake([WhatsAppMessageReceived::class, WhatsAppStatusUpdated::class, SmsDeliveryReportReceived::class]);
        $this->postSample('status')->assertOk();
        Event::assertDispatched(WhatsAppStatusUpdated::class, function ($e) {
            return $e->event['messageId'] === 'wamid.OUT-1' && $e->event['status'] === 'delivered'
                && $e->event['reference'] === 'ref-1' && $e->shouldApplyTo('sent') && !$e->shouldApplyTo('read')
                && $e->key() === 'wamid.OUT-1:delivered';
        });
        Event::assertNotDispatched(WhatsAppMessageReceived::class);
    }

    public function test_signed_customer_message_fires_an_event(): void
    {
        Event::fake([WhatsAppMessageReceived::class, WhatsAppStatusUpdated::class, SmsDeliveryReportReceived::class]);
        $this->postSample('message')->assertOk();
        Event::assertDispatched(WhatsAppMessageReceived::class, function ($e) {
            return $e->event['from'] === '919876543210' && $e->event['button']['id'] === 'delivery-yes';
        });
    }

    public function test_wrong_signature_is_refused(): void
    {
        Event::fake([WhatsAppMessageReceived::class, WhatsAppStatusUpdated::class, SmsDeliveryReportReceived::class]);
        $this->postSample('status', 'sha256=' . str_repeat('0', 64))->assertStatus(401);
        $this->postSample('status', '')->assertStatus(401);
        Event::assertNothingDispatched();
    }

    public function test_no_secret_configured_refuses_everything(): void
    {
        config(['springedge.webhooks.whatsapp_secret' => '']);
        Event::fake([WhatsAppMessageReceived::class, WhatsAppStatusUpdated::class, SmsDeliveryReportReceived::class]);
        $this->postSample('status')->assertStatus(500);
        Event::assertNothingDispatched();
    }

    public function test_route_needs_no_csrf_token(): void
    {
        $this->assertNotContains('web', $this->app['router']->getRoutes()->getByName('springedge.whatsapp.webhook')->gatherMiddleware());
    }

    public function test_sms_delivery_report_fires_an_event(): void
    {
        Event::fake([WhatsAppMessageReceived::class, WhatsAppStatusUpdated::class, SmsDeliveryReportReceived::class]);
        $this->get('/springedge/sms/delivery?token=tok-123&messageid=61-1&status=DELIVRD&recipient=919876543210&label=order-1042')->assertOk();
        Event::assertDispatched(SmsDeliveryReportReceived::class, function ($e) {
            return $e->report->getMessageId() === '61-1' && $e->report->isDelivered() && $e->report->getLabel() === 'order-1042';
        });
    }

    public function test_sms_delivery_report_needs_the_token(): void
    {
        Event::fake([WhatsAppMessageReceived::class, WhatsAppStatusUpdated::class, SmsDeliveryReportReceived::class]);
        $this->get('/springedge/sms/delivery?messageid=61-1&status=DELIVRD')->assertStatus(403);
        $this->get('/springedge/sms/delivery?token=wrong&messageid=61-1&status=DELIVRD')->assertStatus(403);
        Event::assertNothingDispatched();
    }

    public function test_incomplete_sms_delivery_report_is_refused(): void
    {
        Event::fake([WhatsAppMessageReceived::class, WhatsAppStatusUpdated::class, SmsDeliveryReportReceived::class]);
        $this->get('/springedge/sms/delivery?token=tok-123&status=DELIVRD')->assertStatus(400);
        Event::assertNothingDispatched();
    }
}
