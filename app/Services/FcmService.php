<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class FcmService
{
    /**
     * Create a new FCM service instance.
     */
    public function __construct(
        protected ?string $credentialsPath = null,
        protected ?string $projectId = null,
    ) {
        $this->credentialsPath = $this->resolveCredentialsPath(
            $credentialsPath ?? (string) config('services.firebase.credentials', '')
        );
        $this->projectId = $projectId ?? (string) config('services.firebase.project_id', '');
    }

    /**
     * Determine whether Firebase credentials and project ID are configured.
     */
    public function isConfigured(): bool
    {
        return $this->credentialsPath !== ''
            && is_file($this->credentialsPath)
            && $this->getProjectId() !== '';
    }

    /**
     * Get the configured Firebase project ID.
     */
    public function getProjectId(): string
    {
        if ($this->projectId !== '') {
            return $this->projectId;
        }

        if ($this->credentialsPath !== '' && is_file($this->credentialsPath)) {
            $credentials = $this->readCredentials();
            $this->projectId = (string) ($credentials['project_id'] ?? '');
        }

        return $this->projectId;
    }

    /**
     * Send a push notification to a specific device FCM token.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message_id: ?string, error: ?string, status: ?int}
     */
    public function sendToToken(string $token, string $title, string $body, array $data = []): array
    {
        if (trim($token) === '') {
            return [
                'success' => false,
                'message_id' => null,
                'error' => 'FCM device token is empty.',
                'status' => null,
            ];
        }

        return $this->sendMessage(['token' => $token], $title, $body, $data);
    }

    /**
     * Send a push notification to an FCM topic.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message_id: ?string, error: ?string, status: ?int}
     */
    public function sendToTopic(string $topic, string $title, string $body, array $data = []): array
    {
        if (trim($topic) === '') {
            return [
                'success' => false,
                'message_id' => null,
                'error' => 'FCM topic is empty.',
                'status' => null,
            ];
        }

        return $this->sendMessage(['topic' => $topic], $title, $body, $data);
    }

    /**
     * Send a push notification to a user's registered FCM token.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, message_id: ?string, error: ?string, status: ?int}
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): array
    {
        $token = $user->routeNotificationForFcm();

        if (!is_string($token) || trim($token) === '') {
            return [
                'success' => false,
                'message_id' => null,
                'error' => 'User does not have a registered FCM token.',
                'status' => null,
            ];
        }

        return $this->sendToToken($token, $title, $body, $data);
    }

    /**
     * Send a message payload to the FCM HTTP v1 API.
     *
     * @param array<string, string> $target
     * @param array<string, mixed> $data
     * @return array{success: bool, message_id: ?string, error: ?string, status: ?int}
     */
    protected function sendMessage(array $target, string $title, string $body, array $data = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message_id' => null,
                'error' => 'Firebase FCM is not configured.',
                'status' => null,
            ];
        }

        try {
            $accessToken = $this->getAccessToken();
            $projectId = $this->getProjectId();

            $message = array_merge($target, [
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
            ]);

            if ($data !== []) {
                $message['data'] = $this->stringifyData($data);
            }

            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => $message,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message_id' => $response->json('name'),
                    'error' => null,
                    'status' => $response->status(),
                ];
            }

            $errorMessage = (string) ($response->json('error.message') ?? $response->body());
            Log::warning('FCM notification failed.', [
                'status' => $response->status(),
                'error' => $errorMessage,
                'target' => array_keys($target),
            ]);

            return [
                'success' => false,
                'message_id' => null,
                'error' => $errorMessage,
                'status' => $response->status(),
            ];
        } catch (Throwable $exception) {
            Log::error('FCM notification exception.', [
                'message' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'message_id' => null,
                'error' => $exception->getMessage(),
                'status' => null,
            ];
        }
    }

    /**
     * Fetch and cache a Google OAuth2 access token for Firebase Messaging.
     */
    public function getAccessToken(): string
    {
        $cacheKey = 'fcm_oauth_access_token_' . md5($this->credentialsPath);

        return Cache::remember($cacheKey, now()->addMinutes(55), function (): string {
            $credentials = $this->readCredentials();
            $clientEmail = (string) ($credentials['client_email'] ?? '');
            $privateKey = (string) ($credentials['private_key'] ?? '');
            $tokenUri = (string) ($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token');

            if ($clientEmail === '' || $privateKey === '') {
                throw new RuntimeException('Firebase service account credentials are incomplete.');
            }

            $now = time();
            $header = $this->base64UrlEncode((string) json_encode([
                'alg' => 'RS256',
                'typ' => 'JWT',
            ], JSON_THROW_ON_ERROR));

            $claims = $this->base64UrlEncode((string) json_encode([
                'iss' => $clientEmail,
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $tokenUri,
                'iat' => $now,
                'exp' => $now + 3600,
            ], JSON_THROW_ON_ERROR));

            $signingInput = "{$header}.{$claims}";
            $signature = '';

            if (!openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Unable to sign Firebase JWT assertion.');
            }

            $jwt = "{$signingInput}." . $this->base64UrlEncode($signature);

            $response = Http::asForm()->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->failed() || !$response->json('access_token')) {
                throw new RuntimeException(
                    'Failed to obtain Google OAuth2 access token for FCM: ' . $response->body()
                );
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * Read and decode the Firebase service account JSON file.
     *
     * @return array<string, mixed>
     */
    protected function readCredentials(): array
    {
        if (!is_file($this->credentialsPath)) {
            throw new RuntimeException("Firebase credentials file not found at [{$this->credentialsPath}].");
        }

        $decoded = json_decode((string) file_get_contents($this->credentialsPath), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Firebase credentials file contains invalid JSON.');
        }

        return $decoded;
    }

    /**
     * Resolve relative credential paths against the Laravel base path.
     */
    protected function resolveCredentialsPath(string $path): string
    {
        if ($path === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1 || str_starts_with($path, '/') || str_starts_with($path, '\\\\')) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * Convert all data payload values to strings as required by FCM HTTP v1.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    protected function stringifyData(array $data): array
    {
        $stringified = [];

        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $stringified[(string) $key] = $value ? 'true' : 'false';
                continue;
            }

            if (is_array($value) || is_object($value)) {
                $stringified[(string) $key] = (string) json_encode($value);
                continue;
            }

            $stringified[(string) $key] = (string) $value;
        }

        return $stringified;
    }

    /**
     * Base64URL-encode a binary string.
     */
    protected function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
