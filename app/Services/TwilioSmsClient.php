<?php

namespace App\Services;

/**
 * Minimal Twilio SMS sender (HTTP Basic) — no extra Composer dependency.
 */
class TwilioSmsClient
{
    /**
     * @return array{ok: bool, error?: string, sid?: string}
     */
    public function sendSms(string $to, string $body): array
    {
        $sid   = getenv('TWILIO_ACCOUNT_SID') ?: getenv('TWILIO_SID') ?: '';
        $token = getenv('TWILIO_AUTH_TOKEN') ?: '';
        $from  = getenv('TWILIO_SMS_FROM') ?: '';

        if ($sid === '' || $token === '' || $from === '') {
            return ['ok' => false, 'error' => 'Twilio credentials missing (TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, TWILIO_SMS_FROM).'];
        }

        $url  = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';
        $post = http_build_query([
            'From' => $from,
            'To'   => $to,
            'Body' => $body,
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/x-www-form-urlencoded\r\nAuthorization: Basic " . base64_encode($sid . ':' . $token),
                'content' => $post,
                'timeout' => 20,
            ],
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            return ['ok' => false, 'error' => 'HTTP request to Twilio failed.'];
        }

        $json = json_decode($raw, true);
        if (isset($json['sid'])) {
            return ['ok' => true, 'sid' => (string) $json['sid']];
        }

        $msg = $json['message'] ?? $raw;

        return ['ok' => false, 'error' => is_string($msg) ? $msg : 'Twilio error'];
    }
}
