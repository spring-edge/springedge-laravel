# Changelog

## 1.0.0 (2026-12-22)

First release.

- `SpringEdge` facade and container binding for the SpringEdge PHP SDK (`springedge/springedge-php` 1.x), configured from `config/springedge.php` and `.env`.
- Notification channel `springedge-sms` with `SpringEdgeSmsMessage`: DLT template filling, sender ID, delivery-report callback and label, Unicode.
- Notification channel `springedge-whatsapp` with `SpringEdgeWhatsAppMessage`: approved templates with body, header and button values, text within the 24-hour window, another number of the same account, and an SMS fallback that is used only when WhatsApp certainly did not send the message. Each send carries an idempotency key from the notification ID, so a retried queued notification is never sent or charged twice.
- Optional webhook routes: signed WhatsApp messages and delivery updates (`WhatsAppMessageReceived`, `WhatsAppStatusUpdated`) and SMS delivery reports with an optional token (`SmsDeliveryReportReceived`).
- `php artisan springedge:check`: checks the key, sender ID and WhatsApp IDs without sending anything.
- Laravel 10, 11, 12 and 13 on PHP 8.1 to 8.4.
