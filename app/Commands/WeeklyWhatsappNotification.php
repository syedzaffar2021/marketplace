<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Twilio\Rest\Client;

/**
 * @deprecated Prefer `notifications:enqueue` + `notifications:dispatch` and Settings → Notifications (per tenant).
 */
class WeeklyNotification extends BaseCommand
{
    protected $group       = 'Notifications';
    protected $name        = 'notifications:send-weekly';
    protected $description = 'Sends weekly WhatsApp updates to users.';

    public function run(array $params)
    {
        $sid    = getenv('TWILIO_SID');
        $token  = getenv('TWILIO_AUTH_TOKEN');
        $from   = getenv('WHATSAPP_NUMBER'); //'whatsapp:+14155238886'; // Your Twilio WhatsApp number
        $twilio = new Client($sid, $token);

        // Fetch your users from the database
        $userModel = new \App\Models\UserModel();
        $users = $userModel->where('subscribed', 1)->findAll();

        foreach ($users as $user) {
            try {
                $twilio->messages->create(
                    "whatsapp:" . $user->phone, 
                    [
                        "from" => $from,
                        "body" => "Hello {$user->name}, here is your weekly update!"
                    ]
                );
                CLI::write("Sent to: {$user->phone}", 'green');
            } catch (\Exception $e) {
                CLI::error("Failed for {$user->phone}: " . $e->getMessage());
            }
        }
    }
}