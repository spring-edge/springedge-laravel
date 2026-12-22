<?php

namespace SpringEdge\Laravel;

use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;
use SpringEdge\Laravel\Channels\SpringEdgeSmsChannel;
use SpringEdge\Laravel\Channels\SpringEdgeWhatsAppChannel;
use SpringEdge\Laravel\Console\CheckCommand;
use SpringEdge\SpringEdge;
use SpringEdge\WhatsApp\Transport\TransportInterface;

class SpringEdgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/springedge.php', 'springedge');

        $this->app->singleton(SpringEdge::class, function ($app) {
            return new SpringEdge(self::sdkConfig($app['config']->get('springedge', []), $app->bound(TransportInterface::class) ? $app->make(TransportInterface::class) : null));
        });

        $this->app->singleton(SpringEdgeManager::class, function ($app) {
            return new SpringEdgeManager($app);
        });

        $this->app->singleton(SpringEdgeSmsChannel::class, function ($app) {
            return new SpringEdgeSmsChannel($app->make(SpringEdgeManager::class));
        });
        $this->app->singleton(SpringEdgeWhatsAppChannel::class, function ($app) {
            return new SpringEdgeWhatsAppChannel($app->make(SpringEdgeManager::class), $app->make(SpringEdgeSmsChannel::class));
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/springedge.php' => $this->app->configPath('springedge.php'),
            ], 'springedge-config');

            $this->commands([CheckCommand::class]);
        }

        Notification::resolved(function (ChannelManager $channels) {
            $channels->extend('springedge-sms', function ($app) {
                return $app->make(SpringEdgeSmsChannel::class);
            });
            $channels->extend('springedge-whatsapp', function ($app) {
                return $app->make(SpringEdgeWhatsAppChannel::class);
            });
        });

        if ($this->app['config']->get('springedge.webhooks.enabled')) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/webhooks.php');
        }
    }

    /**
     * Maps the Laravel config array to the SDK's constructor settings.
     *
     * @param array $c the "springedge" config
     */
    public static function sdkConfig(array $c, ?TransportInterface $transport = null): array
    {
        $blank = static function ($v) {
            return $v === null || (is_string($v) && trim($v) === '');
        };
        $cfg = ['apiKey' => $c['api_key'] ?? null];
        if (!$blank($c['sender'] ?? null)) {
            $cfg['sender'] = $c['sender'];
        }
        if (!$blank($c['whatsapp']['phone_number_id'] ?? null)) {
            $cfg['phoneNumberId'] = (string) $c['whatsapp']['phone_number_id'];
        }
        if (!$blank($c['whatsapp']['waba_id'] ?? null)) {
            $cfg['wabaId'] = (string) $c['whatsapp']['waba_id'];
        }
        if (isset($c['timeout_ms']) && $c['timeout_ms'] !== null) {
            $cfg['timeoutMs'] = (int) $c['timeout_ms'];
        }
        if (isset($c['max_retries']) && $c['max_retries'] !== null) {
            $cfg['maxRetries'] = (int) $c['max_retries'];
        }
        if (!$blank($c['sms_base_url'] ?? null)) {
            $cfg['smsBaseUrl'] = $c['sms_base_url'];
        }
        if (!$blank($c['whatsapp_base_url'] ?? null)) {
            $cfg['whatsappBaseUrl'] = $c['whatsapp_base_url'];
        }
        if ($transport !== null) {
            $cfg['transport'] = $transport;
        }
        $cfg['userAgent'] = 'springedge-laravel/' . self::VERSION;

        return $cfg;
    }

    const VERSION = '1.0.0';
}
