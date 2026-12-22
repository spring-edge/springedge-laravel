<?php

namespace SpringEdge\Laravel\Channels;

use Illuminate\Notifications\Notification;
use SpringEdge\Laravel\CouldNotSendNotification;
use SpringEdge\Laravel\Messages\SpringEdgeSmsMessage;
use SpringEdge\Laravel\SpringEdgeManager;
use SpringEdge\Sms\SmsSendResult;

/**
 * Notification channel "springedge-sms". The notification needs a toSpringEdgeSms($notifiable) method
 * that returns a SpringEdgeSmsMessage (or the text as a string).
 *
 * Number: the message's to(), else $notifiable->routeNotificationForSpringedgeSms($notification),
 * else routeNotificationForSpringedge(). With no number nothing is sent.
 */
class SpringEdgeSmsChannel
{
    /** @var SpringEdgeManager */
    private $springEdge;

    public function __construct(SpringEdgeManager $springEdge)
    {
        $this->springEdge = $springEdge;
    }

    /**
     * @return SmsSendResult|null
     */
    public function send($notifiable, Notification $notification)
    {
        if (!method_exists($notification, 'toSpringEdgeSms')) {
            throw CouldNotSendNotification::missingMethod($notification, 'toSpringEdgeSms');
        }
        $message = $notification->toSpringEdgeSms($notifiable);
        if (is_string($message)) {
            $message = new SpringEdgeSmsMessage($message);
        }
        if (!$message instanceof SpringEdgeSmsMessage) {
            throw CouldNotSendNotification::wrongMessage($notification, 'toSpringEdgeSms', SpringEdgeSmsMessage::class);
        }

        $to = $message->to ?? self::route($notifiable, $notification, 'springedge-sms');
        if (self::isEmptyRoute($to)) {
            return null;
        }

        return $this->sendMessage($to, $message);
    }

    /**
     * Sends a message to a number (or a list of numbers) directly.
     *
     * @param string|string[] $to
     */
    public function sendMessage($to, SpringEdgeSmsMessage $message): SmsSendResult
    {
        return $this->springEdge->sms()->send($to, $message->content, $message->toOptions());
    }

    /** @internal */
    public static function route($notifiable, Notification $notification, string $driver)
    {
        if (!is_object($notifiable) || !method_exists($notifiable, 'routeNotificationFor')) {
            return null;
        }
        $to = $notifiable->routeNotificationFor($driver, $notification);
        if (self::isEmptyRoute($to)) {
            $to = $notifiable->routeNotificationFor('springedge', $notification);
        }

        return $to;
    }

    /** @internal */
    public static function isEmptyRoute($to): bool
    {
        if (is_array($to)) {
            return count(array_filter($to, static function ($n) {
                return $n !== null && trim((string) $n) !== '';
            })) === 0;
        }

        return $to === null || trim((string) $to) === '';
    }
}
