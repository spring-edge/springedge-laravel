<?php

namespace SpringEdge\Laravel;

/**
 * Thrown for problems in the notification itself (a missing to... method, no such template).
 * Errors from SpringEdge are thrown as SpringEdge\SpringEdgeException.
 */
class CouldNotSendNotification extends \RuntimeException
{
    public static function missingMethod($notification, string $method): self
    {
        return new self(get_class($notification) . ' needs a ' . $method . '($notifiable) method');
    }

    public static function wrongMessage($notification, string $method, string $class): self
    {
        return new self(get_class($notification) . '::' . $method . '() must return a ' . $class);
    }
}
