<?php

namespace SpringEdge\Laravel\Tests\Feature;

use SpringEdge\Laravel\Channels\SpringEdgeWhatsAppChannel;
use SpringEdge\Laravel\CouldNotSendNotification;
use SpringEdge\Laravel\Messages\SpringEdgeSmsMessage;
use SpringEdge\Laravel\Messages\SpringEdgeWhatsAppMessage;
use SpringEdge\Laravel\Tests\Customer;
use SpringEdge\Laravel\Tests\OrderShipped;
use SpringEdge\Laravel\Tests\TestCase;
use SpringEdge\Sms\SmsSendResult;
use SpringEdge\SpringEdgeException;

class WhatsAppChannelTest extends TestCase
{
    private function channel(): SpringEdgeWhatsAppChannel
    {
        return app(SpringEdgeWhatsAppChannel::class);
    }

    private function stats(): array
    {
        return self::mockApi('GET', '/v1/__mock/stats');
    }

    public function test_sends_an_approved_template_with_values(): void
    {
        $n = new OrderShipped(SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042'])->reference('order-1042'));
        $r = $this->channel()->send(new Customer('98765 43210'), $n);
        $this->assertSame('whatsapp', $r['channel']);
        $this->assertStringStartsWith('wamid.', $r['messageId']);
        $this->assertSame(1, $this->stats()['sends']);
    }

    public function test_notify_via_the_channel_name(): void
    {
        (new Customer('9876543210'))->notify(new OrderShipped(SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042'])));
        $this->assertSame(1, $this->stats()['sends']);
    }

    public function test_the_same_notification_is_never_sent_twice(): void
    {
        $n = new OrderShipped(SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042']));
        $n->id = 'notif-1';
        $a = $this->channel()->send(new Customer('9876543210'), $n);
        $b = $this->channel()->send(new Customer('9876543210'), $n); // a queued retry keeps the notification id
        $this->assertSame($a['messageId'], $b['messageId']);
        $this->assertSame(1, $this->stats()['sends']);
    }

    public function test_several_numbers_each_get_one_message_even_with_a_custom_key(): void
    {
        $n = new OrderShipped(SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042'])->idempotencyKey('order-1042')->to(['9876543210', '9123456789']));
        $r = $this->channel()->send(new Customer(null), $n);
        $this->assertCount(2, $r);
        $this->assertNotSame($r[0]['messageId'], $r[1]['messageId']);
        $this->assertSame(2, $this->stats()['sends']);
    }

    public function test_named_variables_and_document_header(): void
    {
        $this->channel()->send(new Customer('9876543210'), new OrderShipped(SpringEdgeWhatsAppMessage::template('appointment_reminder')->body(['first_name' => 'Asha', 'date' => '31 December'])));
        $this->channel()->send(new Customer('9876543210'), new OrderShipped(SpringEdgeWhatsAppMessage::template('invoice_ready')->header(['link' => 'https://example.com/invoice.pdf', 'filename' => 'Invoice.pdf'])->body(['Asha'])));
        $this->assertSame(2, $this->stats()['sends']);
    }

    public function test_missing_values_are_refused_before_sending(): void
    {
        $this->expectException(SpringEdgeException::class);
        try {
            $this->channel()->send(new Customer('9876543210'), new OrderShipped(SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha'])));
        } finally {
            $this->assertSame(0, $this->stats()['sends']);
        }
    }

    public function test_unknown_template_is_reported(): void
    {
        $this->expectException(CouldNotSendNotification::class);
        $this->channel()->send(new Customer('9876543210'), new OrderShipped(SpringEdgeWhatsAppMessage::template('no_such_template')));
    }

    public function test_pending_template_is_not_used(): void
    {
        $this->expectException(CouldNotSendNotification::class);
        $this->channel()->send(new Customer('9876543210'), new OrderShipped(SpringEdgeWhatsAppMessage::template('draft_offer')));
    }

    public function test_text_inside_the_24_hour_window(): void
    {
        $r = $this->channel()->send(new Customer('9876543210'), new OrderShipped(SpringEdgeWhatsAppMessage::text('Your order has shipped.')));
        $this->assertSame('whatsapp', $r['channel']);
    }

    public function test_closed_window_falls_back_to_sms(): void
    {
        $msg = SpringEdgeWhatsAppMessage::text('Your order has shipped.')->smsFallback(SpringEdgeSmsMessage::create()->template('Your OTP is {#var#}. Do not share it.', '482913'));
        $r = $this->channel()->send(new Customer('9123456789'), new OrderShipped($msg));
        $this->assertSame('sms', $r['channel']);
        $this->assertInstanceOf(SmsSendResult::class, $r['sms']);
        $this->assertSame(131047, $r['whatsappError']->getErrorCode());
        $s = $this->stats();
        $this->assertSame(0, $s['sends']);
        $this->assertSame(1, $s['smsSends']);
    }

    public function test_number_not_on_whatsapp_falls_back_to_sms(): void
    {
        $msg = SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042'])->smsFallback('Your OTP is 482913. Do not share it.');
        $r = $this->channel()->send(new Customer('9999999999'), new OrderShipped($msg));
        $this->assertSame('sms', $r['channel']);
        $this->assertSame(1, $this->stats()['smsSends']);
    }

    public function test_without_a_fallback_the_error_is_thrown(): void
    {
        try {
            $this->channel()->send(new Customer('9999999999'), new OrderShipped(SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042'])));
            $this->fail('expected an exception');
        } catch (SpringEdgeException $e) {
            $this->assertSame(131026, $e->getErrorCode());
            $this->assertTrue($e->canFallBackToSms());
        }
        $this->assertSame(0, $this->stats()['smsSends']);
    }

    public function test_an_unclear_answer_never_falls_back(): void
    {
        self::mockApi('POST', '/v1/__mock/fail-next', ['status' => 500, 'body' => ['error' => ['message' => 'boom']]]);
        $msg = SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042'])->smsFallback('Your OTP is 482913. Do not share it.');
        try {
            $this->channel()->send(new Customer('9876543210'), new OrderShipped($msg));
            $this->fail('expected an exception');
        } catch (SpringEdgeException $e) {
            $this->assertFalse($e->canFallBackToSms());
        }
        $this->assertSame(0, $this->stats()['smsSends'], 'it may have been sent, so no SMS');
    }

    public function test_message_needs_template_or_text(): void
    {
        $this->expectException(CouldNotSendNotification::class);
        $this->channel()->send(new Customer('9876543210'), new OrderShipped(new SpringEdgeWhatsAppMessage()));
    }

    public function test_no_number_sends_nothing(): void
    {
        $this->assertNull($this->channel()->send(new Customer(null), new OrderShipped(SpringEdgeWhatsAppMessage::template('order_update')->body(['Asha', '#1042']))));
        $this->assertSame(0, $this->stats()['sends']);
    }
}
