<?php

namespace SpringEdge\Laravel\Messages;

use SpringEdge\Sms\SmsTemplate;
use SpringEdge\Sms\SmsText;

/**
 * An SMS for the springedge-sms notification channel.
 * The text must match one of the DLT-approved templates of the sender ID.
 */
class SpringEdgeSmsMessage
{
    /** @var string */
    public $content = '';
    /** @var string|null */
    public $sender;
    /** @var string|string[]|null */
    public $to;
    /** @var string|null */
    public $callbackUrl;
    /** @var string|null */
    public $label;
    /** @var bool|null */
    public $unicode;

    public function __construct(string $content = '')
    {
        $this->content = $content;
    }

    public static function create(string $content = ''): self
    {
        return new static($content);
    }

    /** The full message text. */
    public function content(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    /**
     * Fills a DLT template's {#var#} blanks in order and uses the result as the text.
     * Each value is checked against the DLT rules (not empty, one line, at most 30 characters).
     *
     * @param string|SmsTemplate $template
     * @param mixed ...$values
     */
    public function template($template, ...$values): self
    {
        $text = $template instanceof SmsTemplate ? $template->getText() : $template;
        $this->content = SmsText::fillTemplate($text, ...$values);

        return $this;
    }

    /** Another sender ID than the configured default. */
    public function sender(string $sender): self
    {
        $this->sender = $sender;

        return $this;
    }

    /**
     * Send to these numbers instead of the notifiable's route.
     *
     * @param string|string[] $to
     */
    public function to($to): self
    {
        $this->to = $to;

        return $this;
    }

    /**
     * Ask SpringEdge to call this URL (GET) with the delivery report. A label is required with it.
     * For the package's own route use SpringEdge::smsCallbackUrl().
     */
    public function callback(string $url, string $label): self
    {
        $this->callbackUrl = $url;
        $this->label = $label;

        return $this;
    }

    /** A label (letters, digits, _ and -) that comes back in the delivery report. */
    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /** Force Unicode on or off. By default it is turned on when the text needs it (Hindi and other scripts). */
    public function unicode(bool $unicode = true): self
    {
        $this->unicode = $unicode;

        return $this;
    }

    /** Options for SpringEdge\Sms\SmsClient::send(). */
    public function toOptions(): array
    {
        $o = [];
        if ($this->sender !== null) {
            $o['sender'] = $this->sender;
        }
        if ($this->callbackUrl !== null) {
            $o['callbackUrl'] = $this->callbackUrl;
        }
        if ($this->label !== null) {
            $o['label'] = $this->label;
        }
        if ($this->unicode !== null) {
            $o['unicode'] = $this->unicode;
        }

        return $o;
    }
}
