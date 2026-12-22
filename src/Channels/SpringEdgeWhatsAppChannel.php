<?php

namespace SpringEdge\Laravel\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use SpringEdge\Laravel\CouldNotSendNotification;
use SpringEdge\Laravel\Messages\SpringEdgeWhatsAppMessage;
use SpringEdge\Laravel\SpringEdgeManager;
use SpringEdge\SpringEdgeException;
use SpringEdge\WhatsApp\Client;
use SpringEdge\WhatsApp\Idempotency;

/**
 * Notification channel "springedge-whatsapp". The notification needs a toSpringEdgeWhatsApp($notifiable)
 * method that returns a SpringEdgeWhatsAppMessage.
 *
 * Number: the message's to(), else $notifiable->routeNotificationForSpringedgeWhatsapp($notification),
 * else routeNotificationForSpringedge(). With no number nothing is sent.
 *
 * Returns, per number, ['channel' => 'whatsapp', 'to' => ..., 'messageId' => ...] or, when the SMS
 * fallback was used, ['channel' => 'sms', 'to' => ..., 'sms' => SmsSendResult, 'whatsappError' => SpringEdgeException].
 * One number gives one such array; several numbers give a list of them.
 */
class SpringEdgeWhatsAppChannel
{
    /** @var SpringEdgeManager */
    private $springEdge;
    /** @var SpringEdgeSmsChannel */
    private $sms;
    /** @var array<string,array> approved templates already looked up in this process */
    private $templates = [];

    public function __construct(SpringEdgeManager $springEdge, SpringEdgeSmsChannel $sms)
    {
        $this->springEdge = $springEdge;
        $this->sms = $sms;
    }

    public function send($notifiable, Notification $notification)
    {
        if (!method_exists($notification, 'toSpringEdgeWhatsApp')) {
            throw CouldNotSendNotification::missingMethod($notification, 'toSpringEdgeWhatsApp');
        }
        $message = $notification->toSpringEdgeWhatsApp($notifiable);
        if (!$message instanceof SpringEdgeWhatsAppMessage) {
            throw CouldNotSendNotification::wrongMessage($notification, 'toSpringEdgeWhatsApp', SpringEdgeWhatsAppMessage::class);
        }

        $to = $message->to ?? SpringEdgeSmsChannel::route($notifiable, $notification, 'springedge-whatsapp');
        if (SpringEdgeSmsChannel::isEmptyRoute($to)) {
            return null;
        }

        $notificationId = (isset($notification->id) && $notification->id !== '') ? (string) $notification->id : (string) Str::uuid();
        $numbers = is_array($to) ? array_values(array_filter($to, static function ($n) {
            return $n !== null && trim((string) $n) !== '';
        })) : [$to];

        $results = [];
        foreach ($numbers as $number) {
            $results[] = $this->sendOne((string) $number, $message, $notificationId, count($numbers) > 1);
        }

        return is_array($to) ? $results : $results[0];
    }

    private function sendOne(string $to, SpringEdgeWhatsAppMessage $message, string $notificationId, bool $several): array
    {
        if ($message->templateName === null && ($message->text === null || $message->text === '')) {
            throw new CouldNotSendNotification('A SpringEdge WhatsApp message needs a template or a text');
        }
        $client = $this->client($message);
        $options = [
            'idempotencyKey' => $message->idempotencyKey !== null
                ? ($several ? Idempotency::key($message->idempotencyKey, $to) : $message->idempotencyKey)
                : Idempotency::key('laravel', $notificationId, $to),
        ];
        if ($message->reference !== null) {
            $options['reference'] = $message->reference;
        }

        try {
            if ($message->templateName !== null) {
                $template = $this->findTemplate($client, $message->templateName, $message->language);
                $sent = $client->sendTemplateWithValues($to, $template, $message->values, $options);
            } else {
                $sent = $client->sendText($to, $message->text, $options);
            }

            return ['channel' => 'whatsapp', 'to' => $to, 'messageId' => $sent['messageId'] ?? null];
        } catch (SpringEdgeException $e) {
            if ($message->smsFallback !== null && $e->canFallBackToSms()) {
                $sms = $this->sms->sendMessage($to, $message->smsFallback);

                return ['channel' => 'sms', 'to' => $to, 'sms' => $sms, 'whatsappError' => $e];
            }
            throw $e;
        }
    }

    private function client(SpringEdgeWhatsAppMessage $message): Client
    {
        if ($message->phoneNumberId === null) {
            return $this->springEdge->whatsapp();
        }

        return $message->wabaId !== null
            ? $this->springEdge->whatsappFor($message->phoneNumberId, $message->wabaId)
            : $this->springEdge->whatsappFor($message->phoneNumberId);
    }

    /** Looks up an approved template by name and language (once per process). */
    private function findTemplate(Client $client, string $name, string $language): array
    {
        $cacheKey = $client->getWabaId() . '|' . $name . '|' . $language;
        if (isset($this->templates[$cacheKey])) {
            return $this->templates[$cacheKey];
        }
        foreach ($client->listTemplates(['name' => $name, 'status' => 'APPROVED']) as $t) {
            if (($t['name'] ?? null) === $name && (string) ($t['language'] ?? '') === $language) {
                return $this->templates[$cacheKey] = $t;
            }
        }
        throw new CouldNotSendNotification('No approved WhatsApp template "' . $name . '" in language "' . $language . '"');
    }
}
