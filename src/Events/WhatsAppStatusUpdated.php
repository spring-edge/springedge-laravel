<?php

namespace SpringEdge\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SpringEdge\WhatsApp\Webhook;

/**
 * A delivery update for a WhatsApp message you sent (signature checked): kind "status", messageId,
 * status (sent, delivered, read, failed), recipient, reference, errors.
 * Updates can arrive twice or out of order: use shouldApplyTo($savedStatus) before saving.
 */
class WhatsAppStatusUpdated
{
    use Dispatchable;

    /** @var array */
    public $event;

    public function __construct(array $event)
    {
        $this->event = $event;
    }

    /** True when this update moves the message forward from the status you saved. */
    public function shouldApplyTo(?string $savedStatus): bool
    {
        return Webhook::shouldApplyStatus($savedStatus, $this->event['status'] ?? null);
    }

    /** "<message id>:<status>", for spotting repeats. */
    public function key(): string
    {
        return Webhook::eventKey($this->event);
    }
}
