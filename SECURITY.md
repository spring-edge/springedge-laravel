# Security

Please report security problems privately to **contact@springedge.com**, not in a public issue. We reply within a few working days.

How this package handles your keys:

- The API key is read from `SPRINGEDGE_API_KEY` and only sent to SpringEdge over HTTPS by the SpringEdge PHP SDK: in the POST body for SMS calls and in the `apikey` header for WhatsApp calls, never in a URL. It is never included in exception messages or logs written by the SDK.
- WhatsApp webhooks are accepted only with a valid `X-Hub-Signature-256` signature, checked against `SPRINGEDGE_WHATSAPP_WEBHOOK_SECRET` with a constant-time comparison. With no secret set, the route refuses every request.
- SMS delivery reports carry no signature. Set `SPRINGEDGE_SMS_DELIVERY_TOKEN` and send with `SpringEdge::smsCallbackUrl()`, so the route accepts only requests that carry your token (compared in constant time).
- The webhook routes are off until you set `SPRINGEDGE_WEBHOOKS_ENABLED=true`.
