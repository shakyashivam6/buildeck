<?php

namespace Tests\Unit;

use App\Services\FcmService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmServiceTest extends TestCase
{
    public function test_fcm_service_resolves_from_container(): void
    {
        $service = app(FcmService::class);

        $this->assertInstanceOf(FcmService::class, $service);
    }

    public function test_is_configured_returns_false_when_credentials_missing(): void
    {
        $service = new FcmService('/non-existent/firebase.json', 'buildeck');

        $this->assertFalse($service->isConfigured());
    }

    public function test_send_to_token_exchanges_jwt_and_posts_fcm_v1_payload(): void
    {
        Cache::flush();

        $service = app(FcmService::class);
        if (!$service->isConfigured()) {
            $this->markTestSkipped('Firebase credentials file is not present.');
        }

        $projectId = $service->getProjectId();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.fake-oauth-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send" => Http::response([
                'name' => "projects/{$projectId}/messages/0:123456789",
            ], 200),
        ]);

        $result = $service->sendToToken(
            token: 'device-fcm-token-123',
            title: 'Order Confirmed',
            body: 'Your order #101 has been confirmed.',
            data: [
                'order_id' => 101,
                'is_urgent' => true,
            ],
        );

        $this->assertTrue($result['success']);
        $this->assertSame("projects/{$projectId}/messages/0:123456789", $result['message_id']);
        $this->assertNull($result['error']);
        $this->assertSame(200, $result['status']);

        Http::assertSent(function ($request) use ($projectId): bool {
            if ($request->url() !== "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send") {
                return false;
            }

            $payload = $request->data();

            return $request->hasHeader('Authorization', 'Bearer ya29.fake-oauth-token')
                && ($payload['message']['token'] ?? null) === 'device-fcm-token-123'
                && ($payload['message']['notification']['title'] ?? null) === 'Order Confirmed'
                && ($payload['message']['notification']['body'] ?? null) === 'Your order #101 has been confirmed.'
                && ($payload['message']['data']['order_id'] ?? null) === '101'
                && ($payload['message']['data']['is_urgent'] ?? null) === 'true';
        });
    }
}
