<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FcmService;
use Illuminate\Console\Command;

class SendTestFcmNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fcm:test
                            {--user= : User ID to send the notification to}
                            {--token= : Raw FCM device token to send to}
                            {--title=BuilDeck Test Notification : Notification title}
                            {--body=Firebase Cloud Messaging is working! : Notification body}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test push notification via Firebase Cloud Messaging';

    /**
     * Execute the console command.
     */
    public function handle(FcmService $fcmService): int
    {
        if (!$fcmService->isConfigured()) {
            $this->error('Firebase FCM is not configured. Check FIREBASE_CREDENTIALS and FIREBASE_PROJECT_ID.');

            return self::FAILURE;
        }

        $title = (string) $this->option('title');
        $body = (string) $this->option('body');
        $token = $this->option('token');
        $userId = $this->option('user');

        if (is_string($token) && trim($token) !== '') {
            $result = $fcmService->sendToToken($token, $title, $body, ['type' => 'test']);
        } elseif ($userId !== null) {
            $user = User::find($userId);

            if (!$user) {
                $this->error("User [{$userId}] not found.");

                return self::FAILURE;
            }

            $result = $fcmService->sendToUser($user, $title, $body, ['type' => 'test']);
        } else {
            $this->error('Provide either --user=<id> or --token=<fcm_token>.');

            return self::FAILURE;
        }

        if ($result['success']) {
            $this->info('FCM notification sent successfully. Message ID: ' . ($result['message_id'] ?? 'n/a'));

            return self::SUCCESS;
        }

        $this->error('FCM notification failed: ' . ($result['error'] ?? 'Unknown error'));

        return self::FAILURE;
    }
}
