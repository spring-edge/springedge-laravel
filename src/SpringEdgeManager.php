<?php

namespace SpringEdge\Laravel;

use Illuminate\Contracts\Container\Container;
use SpringEdge\Sms\SmsClient;
use SpringEdge\SpringEdge;
use SpringEdge\WhatsApp\Client as WhatsAppClient;

/**
 * What the SpringEdge facade points to: the SDK's SMS and WhatsApp clients plus a few Laravel helpers.
 */
class SpringEdgeManager
{
    /** @var Container */
    private $app;

    public function __construct(Container $app)
    {
        $this->app = $app;
    }

    /** The configured SDK instance (SpringEdge\SpringEdge). */
    public function client(): SpringEdge
    {
        return $this->app->make(SpringEdge::class);
    }

    public function sms(): SmsClient
    {
        return $this->client()->sms();
    }

    public function whatsapp(): WhatsAppClient
    {
        return $this->client()->whatsapp();
    }

    /** A WhatsApp client for another number of the same account. */
    public function whatsappFor(string $phoneNumberId, ?string $wabaId = null): WhatsAppClient
    {
        return func_num_args() >= 2
            ? $this->client()->whatsappFor($phoneNumberId, $wabaId)
            : $this->client()->whatsappFor($phoneNumberId);
    }

    /**
     * The full URL of this app's SMS delivery-report route, with the token when one is configured.
     * Pass it as the callbackUrl option (together with a label) when you send an SMS.
     * Needs springedge.webhooks.enabled = true.
     */
    public function smsCallbackUrl(): string
    {
        $config = $this->app->make('config');
        if (!$config->get('springedge.webhooks.enabled')) {
            throw new \LogicException('SpringEdge webhooks are off: set SPRINGEDGE_WEBHOOKS_ENABLED=true to use the SMS delivery route');
        }
        $token = $config->get('springedge.webhooks.sms_token');
        $params = ($token !== null && $token !== '') ? ['token' => $token] : [];

        return $this->app->make('url')->route('springedge.sms.delivery', $params);
    }
}
