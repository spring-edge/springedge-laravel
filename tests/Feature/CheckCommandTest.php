<?php

namespace SpringEdge\Laravel\Tests\Feature;

use SpringEdge\Laravel\Tests\TestCase;

class CheckCommandTest extends TestCase
{
    public function test_check_reports_sms_and_whatsapp_and_sends_nothing(): void
    {
        $this->artisan('springedge:check')
            ->expectsOutputToContain('SMS credit balance: 100')
            ->expectsOutputToContain('Default sender ID SEDEMO: OK')
            ->expectsOutputToContain('WhatsApp number')
            ->expectsOutputToContain('Approved WhatsApp templates: 5')
            ->assertExitCode(0);
        $s = self::mockApi('GET', '/v1/__mock/stats');
        $this->assertSame(0, $s['sends']);
        $this->assertSame(0, $s['smsSends']);
    }

    public function test_unknown_sender_fails(): void
    {
        config(['springedge.sender' => 'NOSUCH']);
        $this->app->forgetInstance(\SpringEdge\SpringEdge::class);
        $this->artisan('springedge:check')
            ->expectsOutputToContain('is not one of the approved sender IDs')
            ->assertExitCode(1);
    }

    public function test_wrong_key_fails(): void
    {
        config(['springedge.api_key' => 'wrong-key']);
        $this->app->forgetInstance(\SpringEdge\SpringEdge::class);
        $this->artisan('springedge:check')->assertExitCode(1);
    }

    public function test_wrong_phone_number_id_fails(): void
    {
        config(['springedge.whatsapp.phone_number_id' => 'OTHER']);
        $this->app->forgetInstance(\SpringEdge\SpringEdge::class);
        $this->artisan('springedge:check')
            ->expectsOutputToContain('is not a number of WABA')
            ->assertExitCode(1);
    }
}
