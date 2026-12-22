<?php

namespace SpringEdge\Laravel\Tests;

use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use SpringEdge\Laravel\Messages\SpringEdgeSmsMessage;
use SpringEdge\Laravel\Messages\SpringEdgeWhatsAppMessage;

class Customer
{
    use Notifiable;

    public $phone;
    public $useGenericRoute = false;

    public function __construct($phone, bool $useGenericRoute = false)
    {
        $this->phone = $phone;
        $this->useGenericRoute = $useGenericRoute;
    }

    public function routeNotificationForSpringedgeSms($notification)
    {
        return $this->useGenericRoute ? null : $this->phone;
    }

    public function routeNotificationForSpringedgeWhatsapp($notification)
    {
        return $this->useGenericRoute ? null : $this->phone;
    }

    public function routeNotificationForSpringedge($notification)
    {
        return $this->useGenericRoute ? $this->phone : null;
    }

    public function getKey()
    {
        return 1;
    }
}

class OtpSms extends Notification
{
    public $code;

    public function __construct(string $code = '482913')
    {
        $this->code = $code;
    }

    public function via($notifiable)
    {
        return ['springedge-sms'];
    }

    public function toSpringEdgeSms($notifiable)
    {
        return SpringEdgeSmsMessage::create()->template('Your OTP is {#var#}. Do not share it.', $this->code);
    }
}

class PlainTextSms extends Notification
{
    public $text;

    public function __construct(string $text)
    {
        $this->text = $text;
    }

    public function via($notifiable)
    {
        return ['springedge-sms'];
    }

    public function toSpringEdgeSms($notifiable)
    {
        return $this->text;
    }
}

class OrderShipped extends Notification
{
    public $message;

    public function __construct(SpringEdgeWhatsAppMessage $message)
    {
        $this->message = $message;
    }

    public function via($notifiable)
    {
        return ['springedge-whatsapp'];
    }

    public function toSpringEdgeWhatsApp($notifiable)
    {
        return $this->message;
    }
}

class NoMethodNotification extends Notification
{
    public function via($notifiable)
    {
        return ['springedge-sms'];
    }
}
