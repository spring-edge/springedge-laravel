<?php

namespace SpringEdge\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A customer's WhatsApp message reached the webhook (signature checked).
 * $event is one flat event from SpringEdge\WhatsApp\Webhook::parse(): kind "message", from, type, text, button, media, ...
 */
class WhatsAppMessageReceived
{
    use Dispatchable;

    /** @var array */
    public $event;

    public function __construct(array $event)
    {
        $this->event = $event;
    }
}
