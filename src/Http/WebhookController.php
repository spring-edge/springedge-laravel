<?php

namespace SpringEdge\Laravel\Http;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use SpringEdge\Laravel\Events\SmsDeliveryReportReceived;
use SpringEdge\Laravel\Events\WhatsAppMessageReceived;
use SpringEdge\Laravel\Events\WhatsAppStatusUpdated;
use SpringEdge\Sms\DeliveryReports;
use SpringEdge\SpringEdgeException;
use SpringEdge\WhatsApp\Webhook;

class WebhookController extends Controller
{
    /** POST: WhatsApp messages and delivery updates, signed with X-Hub-Signature-256. */
    public function whatsapp(Request $request, Dispatcher $events)
    {
        $secret = config('springedge.webhooks.whatsapp_secret');
        if (!is_string($secret) || trim($secret) === '') {
            return new Response('SpringEdge WhatsApp webhook secret is not set', 500);
        }
        $raw = $request->getContent();
        if (!Webhook::verifySignature($raw, (string) $request->header('X-Hub-Signature-256', ''), $secret)) {
            return new Response('Invalid signature', 401);
        }
        try {
            $parsed = Webhook::parse($raw);
        } catch (SpringEdgeException $e) {
            return new Response('Invalid webhook body', 400);
        }
        foreach ($parsed as $event) {
            $kind = $event['kind'] ?? null;
            if ($kind === 'message') {
                $events->dispatch(new WhatsAppMessageReceived($event));
            } elseif ($kind === 'status') {
                $events->dispatch(new WhatsAppStatusUpdated($event));
            }
        }

        return new Response('OK', 200);
    }

    /** GET: SMS delivery report (status, label, recipient, messageid). */
    public function smsDelivery(Request $request, Dispatcher $events)
    {
        $token = config('springedge.webhooks.sms_token');
        if (is_string($token) && $token !== '' && !hash_equals($token, (string) $request->query('token', ''))) {
            return new Response('Invalid token', 403);
        }
        try {
            $report = DeliveryReports::parse($request->query());
        } catch (SpringEdgeException $e) {
            return new Response($e->getMessage(), 400);
        }
        $events->dispatch(new SmsDeliveryReportReceived($report));

        return new Response('OK', 200);
    }
}
