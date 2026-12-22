<?php

namespace SpringEdge\Laravel\Messages;

/**
 * A WhatsApp message for the springedge-whatsapp notification channel: an approved template
 * (works any time) or a text (only within 24 hours of the customer's last message).
 */
class SpringEdgeWhatsAppMessage
{
    /** @var string|null */
    public $templateName;
    /** @var string */
    public $language = 'en';
    /** @var array */
    public $values = [];
    /** @var string|null */
    public $text;
    /** @var string|string[]|null */
    public $to;
    /** @var string|null */
    public $phoneNumberId;
    /** @var string|null */
    public $wabaId;
    /** @var string|null */
    public $reference;
    /** @var string|null */
    public $idempotencyKey;
    /** @var SpringEdgeSmsMessage|null */
    public $smsFallback;

    /** An approved template, by name and language code. */
    public static function template(string $name, string $language = 'en'): self
    {
        $m = new static();
        $m->templateName = $name;
        $m->language = $language;

        return $m;
    }

    /** A free-text message (only within 24 hours of the customer's last message). */
    public static function text(string $text): self
    {
        $m = new static();
        $m->text = $text;

        return $m;
    }

    /**
     * Body values: a list for {{1}}, {{2}}... in order, or an array keyed by name for named variables.
     */
    public function body(array $values): self
    {
        $this->values['body'] = $values;

        return $this;
    }

    /**
     * Header value: ['text' => ...], ['link' => 'https://...'] (image, video or document) or ['id' => media id].
     * A document header may also take 'filename'.
     */
    public function header(array $header): self
    {
        $this->values['header'] = $header;

        return $this;
    }

    /** Values for buttons that take one (a URL ending in a variable, a copy code), keyed by the button's place from 0. */
    public function buttons(array $buttons): self
    {
        $this->values['buttons'] = $buttons;

        return $this;
    }

    /** @param string|string[] $to */
    public function to($to): self
    {
        $this->to = $to;

        return $this;
    }

    /** Send from another WhatsApp number of the same account. */
    public function from(string $phoneNumberId, ?string $wabaId = null): self
    {
        $this->phoneNumberId = $phoneNumberId;
        $this->wabaId = $wabaId;

        return $this;
    }

    /** Your own reference; it comes back in getStatus() and webhook events. */
    public function reference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    /**
     * Overrides the idempotency key. By default the channel uses the notification ID and the number,
     * so a retried queued notification is never sent or charged twice.
     */
    public function idempotencyKey(string $key): self
    {
        $this->idempotencyKey = $key;

        return $this;
    }

    /**
     * Send this SMS instead when WhatsApp certainly did not send the message
     * (for example the number is not on WhatsApp, or the 24-hour window is closed).
     *
     * @param SpringEdgeSmsMessage|string $sms
     */
    public function smsFallback($sms): self
    {
        $this->smsFallback = $sms instanceof SpringEdgeSmsMessage ? $sms : new SpringEdgeSmsMessage((string) $sms);

        return $this;
    }
}
