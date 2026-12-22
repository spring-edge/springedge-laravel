<?php

namespace SpringEdge\Laravel\Tests\Feature;

use Illuminate\Support\Facades\Notification;
use SpringEdge\Laravel\Channels\SpringEdgeSmsChannel;
use SpringEdge\Laravel\CouldNotSendNotification;
use SpringEdge\Laravel\Facades\SpringEdge;
use SpringEdge\Laravel\Tests\Customer;
use SpringEdge\Laravel\Tests\NoMethodNotification;
use SpringEdge\Laravel\Tests\OtpSms;
use SpringEdge\Laravel\Tests\PlainTextSms;
use SpringEdge\Laravel\Tests\TestCase;
use SpringEdge\Sms\SmsSendResult;
use SpringEdge\SpringEdgeException;

class SmsChannelTest extends TestCase
{
    public function test_facade_reaches_the_api(): void
    {
        $this->assertSame(100.0, (float) SpringEdge::sms()->getBalance());
        $this->assertSame('SEDEMO', SpringEdge::sms()->getSender());
        $this->assertInstanceOf(\SpringEdge\SpringEdge::class, SpringEdge::client());
        $this->assertSame(SpringEdge::client(), app(\SpringEdge\SpringEdge::class), 'one shared SDK instance');
    }

    public function test_notification_sends_an_sms_to_the_route(): void
    {
        $result = app(SpringEdgeSmsChannel::class)->send(new Customer('98765 43210'), new OtpSms('482913'));
        $this->assertInstanceOf(SmsSendResult::class, $result);
        $this->assertCount(1, $result->getMessageIds());
        $this->assertSame(['919876543210'], $result->getRecipients());
        $this->assertSame(1, self::mockApi('GET', '/v1/__mock/stats')['smsSends']);
    }

    public function test_notify_via_the_channel_name(): void
    {
        (new Customer('+91 98765 43210'))->notify(new OtpSms());
        $this->assertSame(1, self::mockApi('GET', '/v1/__mock/stats')['smsSends']);
    }

    public function test_on_demand_route(): void
    {
        Notification::route('springedge-sms', '9876543210')->notify(new OtpSms());
        $this->assertSame(1, self::mockApi('GET', '/v1/__mock/stats')['smsSends']);
    }

    public function test_generic_springedge_route_is_used_as_fallback(): void
    {
        (new Customer('9876543210', true))->notify(new OtpSms());
        $this->assertSame(1, self::mockApi('GET', '/v1/__mock/stats')['smsSends']);
    }

    public function test_string_message_is_accepted(): void
    {
        (new Customer('9876543210'))->notify(new PlainTextSms('Your OTP is 111222. Do not share it.'));
        $this->assertSame(1, self::mockApi('GET', '/v1/__mock/stats')['smsSends']);
    }

    public function test_no_number_sends_nothing(): void
    {
        $this->assertNull(app(SpringEdgeSmsChannel::class)->send(new Customer(null), new OtpSms()));
        $this->assertNull(app(SpringEdgeSmsChannel::class)->send(new Customer('  '), new OtpSms()));
        $this->assertSame(0, self::mockApi('GET', '/v1/__mock/stats')['smsSends']);
    }

    public function test_text_outside_the_dlt_templates_is_refused_with_springedges_reason(): void
    {
        try {
            (new Customer('9876543210'))->notify(new PlainTextSms('Hello there'));
            $this->fail('expected an exception');
        } catch (SpringEdgeException $e) {
            $this->assertStringContainsString('Invalid Template Match', $e->getMessage());
        }
        $this->assertSame(0, self::mockApi('GET', '/v1/__mock/stats')['smsSends']);
    }

    public function test_missing_method_is_reported(): void
    {
        $this->expectException(CouldNotSendNotification::class);
        app(SpringEdgeSmsChannel::class)->send(new Customer('9876543210'), new NoMethodNotification());
    }

    public function test_hindi_text_goes_as_unicode(): void
    {
        $r = SpringEdge::sms()->send('9876543210', 'Asha, आपका ऑर्डर 1042 भेज दिया गया है - Spring Edge');
        $this->assertCount(1, $r->getMessageIds());
    }

    public function test_sms_callback_url_uses_the_package_route_and_token(): void
    {
        $this->assertSame('http://localhost/springedge/sms/delivery?token=tok-123', SpringEdge::smsCallbackUrl());
    }
}
