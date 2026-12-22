<?php

namespace SpringEdge\Laravel\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use SpringEdge\Laravel\SpringEdgeServiceProvider;

/**
 * Tests run against the mock SpringEdge API in mock-server/ (nothing real is sent):
 *   node mock-server/server.mjs 8787 &   then   MOCK_URL=http://127.0.0.1:8787 vendor/bin/phpunit
 */
abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
        self::mockApi('POST', '/v1/__mock/reset');
    }

    protected function getPackageProviders($app)
    {
        return [SpringEdgeServiceProvider::class];
    }

    protected function getPackageAliases($app)
    {
        return ['SpringEdge' => \SpringEdge\Laravel\Facades\SpringEdge::class];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('springedge.api_key', 'test-key');
        $app['config']->set('springedge.sender', 'SEDEMO');
        $app['config']->set('springedge.whatsapp.phone_number_id', 'PNID-MOCK');
        $app['config']->set('springedge.whatsapp.waba_id', 'WABA-MOCK');
        $app['config']->set('springedge.sms_base_url', self::mockUrl() . '/api');
        $app['config']->set('springedge.whatsapp_base_url', self::mockUrl() . '/v1');
        $app['config']->set('springedge.max_retries', 0);
        $app['config']->set('springedge.webhooks.enabled', true);
        $app['config']->set('springedge.webhooks.whatsapp_secret', 'mock-signing-secret');
        $app['config']->set('springedge.webhooks.sms_token', 'tok-123');
    }

    public static function mockUrl(): string
    {
        $url = getenv('MOCK_URL');
        if (!is_string($url) || $url === '') {
            throw new \RuntimeException('MOCK_URL is not set. Start the mock: node mock-server/server.mjs 8787, then MOCK_URL=http://127.0.0.1:8787');
        }

        return rtrim($url, '/');
    }

    /** Calls a mock control endpoint and returns the decoded JSON. */
    public static function mockApi(string $method, string $path, ?array $body = null): array
    {
        $ctx = stream_context_create(['http' => [
            'method' => $method,
            'header' => "Content-Type: application/json\r\n",
            'content' => $body === null ? '' : json_encode($body),
            'ignore_errors' => true,
            'timeout' => 5,
        ]]);
        $out = @file_get_contents(self::mockUrl() . $path, false, $ctx);
        if ($out === false) {
            throw new \RuntimeException('The mock SpringEdge API is not reachable at ' . self::mockUrl());
        }

        return json_decode($out, true) ?? [];
    }
}
