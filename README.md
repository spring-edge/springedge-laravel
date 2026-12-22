# SpringEdge Messaging for Laravel

[![Tests](https://github.com/spring-edge/springedge-laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/spring-edge/springedge-laravel/actions/workflows/ci.yml)
[![Latest release](https://img.shields.io/github/v/release/spring-edge/springedge-laravel)](https://github.com/spring-edge/springedge-laravel/releases/latest)
[![Laravel 12 and 13](https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20)](https://laravel.com)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

**SMS and WhatsApp messaging for Laravel**, through your [SpringEdge](https://www.springedge.com) account. Send DLT-approved SMS and WhatsApp templates as Laravel notifications, fall back to SMS when WhatsApp cannot deliver, and receive WhatsApp replies, delivery updates and SMS delivery reports as Laravel events.

Built on the official [SpringEdge PHP SDK](https://github.com/spring-edge/springedge-php).

## Contents

- [Install](#install)
- [Send an SMS](#send-an-sms)
- [Send WhatsApp](#send-whatsapp)
- [WhatsApp first, SMS if it fails](#whatsapp-first-sms-if-it-fails)
- [Webhooks and delivery reports](#webhooks-and-delivery-reports)
- [Use the SDK directly](#use-the-sdk-directly)
- [Settings](#settings)
- [Testing](#testing)

## Install

Laravel 12 or 13 on PHP 8.2 or newer (the Laravel versions that still get security fixes).

```bash
composer require springedge/springedge-laravel
```

> The SpringEdge PHP SDK is not on Packagist yet. Until it is, add its repository to your app's `composer.json` first:
> `composer config repositories.springedge-php vcs https://github.com/spring-edge/springedge-php`

Add your keys to `.env`:

```dotenv
SPRINGEDGE_API_KEY=your-api-key            # SpringEdge panel > Developers > API Keys
SPRINGEDGE_SENDER=SEDEMO                   # your DLT-approved sender ID

# Only for WhatsApp (SpringEdge panel > WhatsApp > Connections)
SPRINGEDGE_WHATSAPP_PHONE_NUMBER_ID=
SPRINGEDGE_WHATSAPP_WABA_ID=
```

Check the setup. This sends nothing:

```bash
php artisan springedge:check
```

To change more settings, publish the config file: `php artisan vendor:publish --tag=springedge-config`.

## Send an SMS

In India, SMS text must match one of your DLT-approved templates for the sender ID; only the `{#var#}` parts may change.

```php
use Illuminate\Notifications\Notification;
use SpringEdge\Laravel\Messages\SpringEdgeSmsMessage;

class LoginOtp extends Notification
{
    public function __construct(private string $code) {}

    public function via($notifiable)
    {
        return ['springedge-sms'];
    }

    public function toSpringEdgeSms($notifiable)
    {
        return SpringEdgeSmsMessage::create()
            ->template('Your OTP is {#var#}. Do not share it.', $this->code);   // or ->content('full text')
    }
}
```

Tell Laravel which number to use on your model:

```php
public function routeNotificationForSpringedgeSms($notification)
{
    return $this->phone;          // '98765 43210', '+91 98765 43210' and '098765 43210' all work
}
```

Then `$user->notify(new LoginOtp('482913'));`, or without a model: `Notification::route('springedge-sms', '9876543210')->notify(...)`.

More options on `SpringEdgeSmsMessage`: `->sender('ABCDEF')`, `->to([...])`, `->callback($url, $label)` for a delivery report, `->unicode()`. Hindi and other scripts are sent as Unicode automatically.

A `routeNotificationForSpringedge()` method on the model is used for both channels when the channel-specific one is missing.

## Send WhatsApp

Templates work any time; free text only within 24 hours of the customer's last message.

```php
use SpringEdge\Laravel\Messages\SpringEdgeWhatsAppMessage;

class OrderShipped extends Notification
{
    public function __construct(private Order $order) {}

    public function via($notifiable)
    {
        return ['springedge-whatsapp'];
    }

    public function toSpringEdgeWhatsApp($notifiable)
    {
        return SpringEdgeWhatsAppMessage::template('order_update', 'en')   // "Hi {{1}}, order {{2}} has shipped."
            ->body([$notifiable->name, $this->order->number])
            ->reference('order-' . $this->order->id);
    }
}
```

The number comes from `routeNotificationForSpringedgeWhatsapp()` (or `routeNotificationForSpringedge()`) on the model.

| Method | |
|---|---|
| `template($name, $language = 'en')` | An approved template. The channel looks it up in your account once per process. |
| `body([...])` | Values for `{{1}}`, `{{2}}`... in order, or `['first_name' => ...]` for named variables |
| `header([...])` | `['text' => ...]`, `['link' => 'https://...']` for an image, video or document (with `'filename'`), or `['id' => $mediaId]` |
| `buttons([...])` | Values for buttons that take one (a URL ending in a variable, a copy code), keyed by the button's place from 0 |
| `text($text)` | A free-text message (24-hour window only) |
| `to(...)`, `from($phoneNumberId, $wabaId)` | Another number to send to, or another WhatsApp number of your account to send from |
| `reference($ref)` | Comes back in delivery updates |
| `idempotencyKey($key)` | Overrides the default key |

Missing or extra template values are reported before anything is sent. Every send carries an idempotency key made from the notification ID and the number, so a queued notification that is retried is never sent or charged twice.

## WhatsApp first, SMS if it fails

```php
return SpringEdgeWhatsAppMessage::template('order_update')
    ->body([$notifiable->name, $this->order->number])
    ->smsFallback(
        SpringEdgeSmsMessage::create()->template('Your order {#var#} has shipped. - Sharma Traders', $this->order->number)
    );
```

The SMS goes only when WhatsApp certainly did not send the message: for example the number is not on WhatsApp, or the 24-hour window is closed for a text. After an unclear answer (a timeout or a server error) no SMS is sent, because the WhatsApp message may have gone out. The channel returns `['channel' => 'whatsapp', 'messageId' => ...]` or `['channel' => 'sms', 'sms' => ..., 'whatsappError' => ...]`, which you receive in Laravel's `NotificationSent` event.

## Webhooks and delivery reports

Turn on the routes in `.env`:

```dotenv
SPRINGEDGE_WEBHOOKS_ENABLED=true
SPRINGEDGE_WHATSAPP_WEBHOOK_SECRET=     # SpringEdge panel > WhatsApp API > Webhook settings (signing secret)
SPRINGEDGE_SMS_DELIVERY_TOKEN=          # any long random string
```

| Route | For | Laravel event |
|---|---|---|
| `POST /springedge/whatsapp/webhook` | WhatsApp replies and delivery updates. Enter this URL (https) in the SpringEdge panel under WhatsApp API > Webhook settings. Requests without a valid `X-Hub-Signature-256` are refused. | `WhatsAppMessageReceived`, `WhatsAppStatusUpdated` |
| `GET /springedge/sms/delivery` | SMS delivery reports for messages sent with `->callback(SpringEdge::smsCallbackUrl(), $label)` | `SmsDeliveryReportReceived` |

The routes sit outside the `web` middleware group, so no CSRF token is needed. Paths and middleware can be changed in `config/springedge.php`.

```php
use SpringEdge\Laravel\Events\WhatsAppStatusUpdated;

Event::listen(function (WhatsAppStatusUpdated $e) {
    $msg = Message::where('wamid', $e->event['messageId'])->first();
    if ($msg && $e->shouldApplyTo($msg->status)) {     // updates can arrive twice or out of order
        $msg->update(['status' => $e->event['status']]);
    }
});
```

`WhatsAppMessageReceived::$event` holds `from`, `name`, `type`, `text`, `button`, `media`, `location` and more (see the [PHP SDK](https://github.com/spring-edge/springedge-php#springedge-whatsapp-for-php)). `SmsDeliveryReportReceived::$report` has `getMessageId()`, `getStatus()`, `isDelivered()` and `getLabel()`.

## Use the SDK directly

The facade gives you the SDK's SMS and WhatsApp clients:

```php
use SpringEdge\Laravel\Facades\SpringEdge;

SpringEdge::sms()->send('9876543210', 'Your OTP is 482913. Do not share it.');
SpringEdge::sms()->getBalance();
SpringEdge::sms()->listTemplates();                 // your approved DLT templates
SpringEdge::whatsapp()->getStatus($messageId);
SpringEdge::whatsapp()->listTemplates(['status' => 'APPROVED']);
```

You can also type-hint `SpringEdge\SpringEdge` in any class the container builds. Everything the SDK offers is documented in its [README](https://github.com/spring-edge/springedge-php).

## Settings

| `.env` | Default | |
|---|---|---|
| `SPRINGEDGE_API_KEY` | required | One key for SMS and WhatsApp |
| `SPRINGEDGE_SENDER` | none | Default SMS sender ID |
| `SPRINGEDGE_WHATSAPP_PHONE_NUMBER_ID`, `SPRINGEDGE_WHATSAPP_WABA_ID` | none | Needed for WhatsApp |
| `SPRINGEDGE_TIMEOUT_MS` | 30000 | Per request |
| `SPRINGEDGE_MAX_RETRIES` | 2 | Retries after HTTP 429 only |
| `SPRINGEDGE_SMS_BASE_URL`, `SPRINGEDGE_WHATSAPP_BASE_URL` | SpringEdge | For a proxy or a test server |
| `SPRINGEDGE_WEBHOOKS_ENABLED` | false | Registers the webhook routes |
| `SPRINGEDGE_WHATSAPP_WEBHOOK_SECRET`, `SPRINGEDGE_SMS_DELIVERY_TOKEN` | none | See [Webhooks](#webhooks-and-delivery-reports) |

To route every request through your own HTTP client, bind `SpringEdge\WhatsApp\Transport\TransportInterface` in the container; the package uses it for SMS and WhatsApp.

## Testing

In your own tests, `Notification::fake()` works as usual, and the `SPRINGEDGE_*_BASE_URL` settings can point at a test server.

This package's tests run against a mock SpringEdge API (`mock-server/`, Node 18+), so nothing real is sent:

```bash
composer config repositories.springedge-php vcs https://github.com/spring-edge/springedge-php   # until the SDK is on Packagist
composer install
node mock-server/server.mjs 8787 &
MOCK_URL=http://127.0.0.1:8787 vendor/bin/phpunit
```

CI runs them on Laravel 12 (PHP 8.2 and 8.4) and Laravel 13 (PHP 8.3, 8.4 and 8.5).

## Support

- Email: [contact@springedge.com](mailto:contact@springedge.com)
- Bugs and feature requests: [GitHub issues](https://github.com/spring-edge/springedge-laravel/issues)
- Security issues: see [SECURITY.md](SECURITY.md)

## License

[MIT](LICENSE) © Spring Edge
