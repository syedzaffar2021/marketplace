<?php

namespace App\Commands;

use App\Models\NotificationOutboxModel;
use App\Services\TwilioSmsClient;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class NotificationsDispatch extends BaseCommand
{
    protected $group       = 'Notifications';
    protected $name        = 'notifications:dispatch';
    protected $description = 'Send pending notification_outbox rows (SMS via Twilio when configured).';

    public function run(array $params)
    {
        if (! db_connect()->tableExists('notification_outbox')) {
            CLI::error('Table notification_outbox not found. Run migrations.');

            return;
        }

        $model  = new NotificationOutboxModel();
        $twilio = new TwilioSmsClient();
        $now    = date('Y-m-d H:i:s');

        $rows = $model->where('status', 'pending')
            ->groupStart()
                ->where('scheduled_at <=', $now)
                ->orWhere('scheduled_at', null)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->findAll(50);

        if ($rows === []) {
            CLI::write('No pending notifications.', 'yellow');

            return;
        }

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $model->update($id, ['status' => 'processing', 'attempts' => (int) $row['attempts'] + 1]);

            $channel   = (string) $row['channel'];
            $recipient = trim((string) ($row['recipient'] ?? ''));
            $payload   = json_decode((string) ($row['payload'] ?? '{}'), true) ?: [];
            $body      = (string) ($payload['body'] ?? '');

            if ($recipient === '' || $body === '') {
                $model->update($id, ['status' => 'failed', 'last_error' => 'Missing recipient or body']);
                CLI::error("Job #{$id}: missing recipient/body");

                continue;
            }

            if ($channel === 'sms') {
                $res = $twilio->sendSms($recipient, $body);
                if ($res['ok']) {
                    $model->update($id, [
                        'status'  => 'sent',
                        'sent_at' => date('Y-m-d H:i:s'),
                        'last_error' => null,
                    ]);
                    CLI::write("Sent SMS job #{$id} to {$recipient}", 'green');
                } else {
                    $model->update($id, ['status' => 'failed', 'last_error' => $res['error'] ?? 'Unknown']);
                    CLI::error("Job #{$id} failed: " . ($res['error'] ?? 'Unknown'));
                }

                continue;
            }

            $model->update($id, ['status' => 'failed', 'last_error' => 'Unsupported channel: ' . $channel]);
            CLI::error("Job #{$id}: unsupported channel {$channel}");
        }
    }
}
