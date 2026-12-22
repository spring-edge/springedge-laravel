<?php

namespace SpringEdge\Laravel\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SpringEdge\Laravel\Messages\SpringEdgeSmsMessage;
use SpringEdge\Laravel\Messages\SpringEdgeWhatsAppMessage;
use SpringEdge\Laravel\SpringEdgeServiceProvider;
use SpringEdge\ValidationException;

class SdkConfigTest extends TestCase
{
    public function test_maps_laravel_config_to_sdk_settings(): void
    {
        $cfg = SpringEdgeServiceProvider::sdkConfig([
            'api_key' => 'k',
            'sender' => 'SEDEMO',
            'whatsapp' => ['phone_number_id' => 123, 'waba_id' => '456'],
            'timeout_ms' => '15000',
            'max_retries' => 1,
            'sms_base_url' => 'http://127.0.0.1:1/api',
            'whatsapp_base_url' => '',
        ]);
        $this->assertSame('k', $cfg['apiKey']);
        $this->assertSame('SEDEMO', $cfg['sender']);
        $this->assertSame('123', $cfg['phoneNumberId']);
        $this->assertSame('456', $cfg['wabaId']);
        $this->assertSame(15000, $cfg['timeoutMs']);
        $this->assertSame(1, $cfg['maxRetries']);
        $this->assertSame('http://127.0.0.1:1/api', $cfg['smsBaseUrl']);
        $this->assertArrayNotHasKey('whatsappBaseUrl', $cfg, 'empty base URL means the real API');
        $this->assertStringStartsWith('springedge-laravel/', $cfg['userAgent']);
    }

    public function test_blank_values_are_left_out(): void
    {
        $cfg = SpringEdgeServiceProvider::sdkConfig(['api_key' => 'k', 'sender' => '  ', 'whatsapp' => ['phone_number_id' => null, 'waba_id' => '']]);
        $this->assertArrayNotHasKey('sender', $cfg);
        $this->assertArrayNotHasKey('phoneNumberId', $cfg);
        $this->assertArrayNotHasKey('wabaId', $cfg);
    }

    public function test_sms_message_options(): void
    {
        $m = SpringEdgeSmsMessage::create('Hi')->sender('ABCDEF')->callback('https://example.com/cb', 'order-1')->unicode(false);
        $this->assertSame(['sender' => 'ABCDEF', 'callbackUrl' => 'https://example.com/cb', 'label' => 'order-1', 'unicode' => false], $m->toOptions());
        $this->assertSame([], SpringEdgeSmsMessage::create('Hi')->toOptions());
    }

    public function test_sms_template_fills_blanks_and_checks_dlt_rules(): void
    {
        $this->assertSame('Your OTP is 482913. Do not share it.', SpringEdgeSmsMessage::create()->template('Your OTP is {#var#}. Do not share it.', '482913')->content);
        $this->expectException(ValidationException::class);
        SpringEdgeSmsMessage::create()->template('Your OTP is {#var#}. Do not share it.', str_repeat('x', 31));
    }

    public function test_whatsapp_message_builder(): void
    {
        $m = SpringEdgeWhatsAppMessage::template('order_update', 'en')->body(['Asha', '#1042'])->header(['link' => 'https://example.com/a.pdf'])->buttons([1 => 'SAVE20'])->reference('ref-1')->smsFallback('Your OTP is 1. Do not share it.');
        $this->assertSame('order_update', $m->templateName);
        $this->assertSame(['body' => ['Asha', '#1042'], 'header' => ['link' => 'https://example.com/a.pdf'], 'buttons' => [1 => 'SAVE20']], $m->values);
        $this->assertSame('ref-1', $m->reference);
        $this->assertInstanceOf(SpringEdgeSmsMessage::class, $m->smsFallback);
        $this->assertSame('Hello', SpringEdgeWhatsAppMessage::text('Hello')->text);
    }
}
