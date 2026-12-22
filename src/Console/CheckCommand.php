<?php

namespace SpringEdge\Laravel\Console;

use Illuminate\Console\Command;
use SpringEdge\Laravel\SpringEdgeManager;
use SpringEdge\SpringEdgeException;

/**
 * php artisan springedge:check  - checks the API key, sender ID and WhatsApp IDs. Sends nothing.
 */
class CheckCommand extends Command
{
    protected $signature = 'springedge:check';

    protected $description = 'Check the SpringEdge API key, sender ID and WhatsApp IDs (sends nothing)';

    public function handle(SpringEdgeManager $springEdge): int
    {
        $failed = false;

        try {
            $sms = $springEdge->sms();
            $this->info('SMS credit balance: ' . $sms->getBalance());
            $senders = $sms->listSenders();
            $names = array_map(static function ($s) {
                return $s->getName();
            }, $senders);
            $this->line('Approved sender IDs: ' . ($names ? implode(', ', $names) : 'none'));
            $default = $sms->getSender();
            if ($default === null || $default === '') {
                $this->warn('No default sender ID: set SPRINGEDGE_SENDER, or pass ->sender() on each SMS.');
            } elseif (!in_array($default, $names, true)) {
                $this->error('The default sender ID ' . $default . ' is not one of the approved sender IDs of this account.');
                $failed = true;
            } else {
                $this->line('Default sender ID ' . $default . ': OK');
            }
        } catch (SpringEdgeException $e) {
            $this->error('SMS: ' . $e->getMessage());
            $failed = true;
        }

        $config = $this->laravel['config'];
        $pnid = $config->get('springedge.whatsapp.phone_number_id');
        $waba = $config->get('springedge.whatsapp.waba_id');
        if (empty($pnid) || empty($waba)) {
            $this->line('WhatsApp: not set up (SPRINGEDGE_WHATSAPP_PHONE_NUMBER_ID and SPRINGEDGE_WHATSAPP_WABA_ID are empty).');
        } else {
            try {
                $check = $springEdge->whatsapp()->testConnection();
                if (!($check['phoneNumberFound'] ?? false)) {
                    $this->error('WhatsApp: the key works, but phone number ID ' . $pnid . ' is not a number of WABA ' . $waba . '.');
                    $failed = true;
                } else {
                    $this->info('WhatsApp number ' . ($check['displayPhoneNumber'] ?? $pnid) . ($check['verifiedName'] ? ' (' . $check['verifiedName'] . ')' : '') . ': OK');
                    $templates = $springEdge->whatsapp()->listTemplates(['status' => 'APPROVED']);
                    $this->line('Approved WhatsApp templates: ' . count($templates));
                }
            } catch (SpringEdgeException $e) {
                $this->error('WhatsApp: ' . $e->getMessage());
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
