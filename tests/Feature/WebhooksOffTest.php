<?php

namespace SpringEdge\Laravel\Tests\Feature;

use SpringEdge\Laravel\Facades\SpringEdge;
use SpringEdge\Laravel\Tests\TestCase;

class WebhooksOffTest extends TestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);
        $app['config']->set('springedge.webhooks.enabled', false);
    }

    public function test_no_routes_when_webhooks_are_off(): void
    {
        $this->assertNull($this->app['router']->getRoutes()->getByName('springedge.whatsapp.webhook'));
        $this->post('/springedge/whatsapp/webhook')->assertNotFound();
        $this->expectException(\LogicException::class);
        SpringEdge::smsCallbackUrl();
    }
}
