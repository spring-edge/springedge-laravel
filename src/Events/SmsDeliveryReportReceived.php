<?php

namespace SpringEdge\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SpringEdge\Sms\DeliveryReport;

/**
 * SpringEdge called the SMS delivery route for a message sent with a callback URL.
 * $report: getMessageId(), getStatus() (e.g. DELIVRD), getRecipient(), getLabel(), isDelivered(), isFinal().
 */
class SmsDeliveryReportReceived
{
    use Dispatchable;

    /** @var DeliveryReport */
    public $report;

    public function __construct(DeliveryReport $report)
    {
        $this->report = $report;
    }
}
