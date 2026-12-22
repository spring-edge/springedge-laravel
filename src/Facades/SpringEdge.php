<?php

namespace SpringEdge\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use SpringEdge\Laravel\SpringEdgeManager;

/**
 * @method static \SpringEdge\SpringEdge client()
 * @method static \SpringEdge\Sms\SmsClient sms()
 * @method static \SpringEdge\WhatsApp\Client whatsapp()
 * @method static \SpringEdge\WhatsApp\Client whatsappFor(string $phoneNumberId, ?string $wabaId = null)
 * @method static string smsCallbackUrl()
 *
 * @see \SpringEdge\Laravel\SpringEdgeManager
 */
class SpringEdge extends Facade
{
    protected static function getFacadeAccessor()
    {
        return SpringEdgeManager::class;
    }
}
