<?php

namespace App\Services;

use ExpoSDK\Expo;
use ExpoSDK\ExpoMessage;
use Illuminate\Support\Facades\Log;

class ExpoNotificationService
{
    protected $expo;

    public function __construct()
    {
        $this->expo = new Expo();
    }

    /**
     * Send notification to a single Expo push token
     *
     * @param string $token Expo push token
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data payload
     * @param array $options Additional options (sound, badge, etc.)
     * @return bool
     */
    public function sendToToken(string $token, string $title, string $body, array $data = [], array $options = []): bool
    {
        try {
            $message = (new ExpoMessage([
                'title' => $title,
                'body' => $body,
                'data' => $data,
            ]))
            ->setTo($token)
            ->setSound($options['sound'] ?? 'default')
            ->setBadge($options['badge'] ?? null)
            ->setPriority($options['priority'] ?? 'default')
            ->setChannelId($options['channelId'] ?? null);

            if (isset($options['ttl'])) {
                $message->setTtl($options['ttl']);
            }

            $response = $this->expo->send($message)->push();

            if ($response[0]['status'] === 'ok') {
                return true;
            }

            Log::error('Expo notification failed', [
                'response' => $response,
                'token' => $token
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('Expo send failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send notification to multiple users (extracts tokens from User models)
     *
     * @param \Illuminate\Support\Collection $users Collection of User models
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data payload
     * @param array $options Additional options
     * @return array Results of the send operation
     */
    public function sendToUsers($users, string $title, string $body, array $data = [], array $options = []): array
    {
        $tokens = $users->pluck('expo_push_token')->filter()->toArray();
        
        if (empty($tokens)) {
            return ['success' => 0, 'failure' => 0];
        }
        
        return $this->sendToMultipleTokens($tokens, $title, $body, $data, $options);
    }

    /**
     * Send notification to multiple Expo push tokens
     *
     * @param array $tokens Array of Expo push tokens
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data payload
     * @param array $options Additional options
     * @return array Results of the send operation
     */
    public function sendToMultipleTokens(array $tokens, string $title, string $body, array $data = [], array $options = []): array
    {
        try {
            $messages = [];
            
            foreach ($tokens as $token) {
                $message = (new ExpoMessage([
                    'title' => $title,
                    'body' => $body,
                    'data' => $data,
                ]))
                ->setTo($token)
                ->setSound($options['sound'] ?? 'default')
                ->setBadge($options['badge'] ?? null)
                ->setPriority($options['priority'] ?? 'default');

                if (isset($options['ttl'])) {
                    $message->setTtl($options['ttl']);
                }

                $messages[] = $message;
            }

            $responses = $this->expo->send($messages)->push();

            $success = 0;
            $failure = 0;

            foreach ($responses as $response) {
                if ($response['status'] === 'ok') {
                    $success++;
                } else {
                    $failure++;
                    Log::error('Expo notification failed for token', [
                        'response' => $response
                    ]);
                }
            }

            return [
                'success' => $success,
                'failure' => $failure,
            ];
        } catch (\Exception $e) {
            Log::error('Expo multicast send failed: ' . $e->getMessage());
            return [
                'success' => 0,
                'failure' => count($tokens),
            ];
        }
    }

    /**
     * Send notification with custom payload
     *
     * @param string $token Expo push token
     * @param array $payload Custom payload
     * @return bool
     */
    public function sendCustom(string $token, array $payload): bool
    {
        try {
            $message = new ExpoMessage($payload);
            $message->setTo($token);

            $response = $this->expo->send($message)->push();

            if ($response[0]['status'] === 'ok') {
                return true;
            }

            Log::error('Expo custom notification failed', [
                'response' => $response,
                'token' => $token
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('Expo custom send failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate an Expo push token
     *
     * @param string $token Expo push token
     * @return bool
     */
    public function validateToken(string $token): bool
    {
        // Expo push tokens follow this format:
        // ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]
        // or ExpoPushToken[xxxxxxxxxxxxxxxxxxxxxx] (new format)
        return preg_match('/^Expo(nent)?PushToken\[.+\]$/', $token) === 1;
    }

    /**
     * Get receipt for a notification ticket ID
     *
     * @param string $ticketId Ticket ID from send response
     * @return array|null
     */
    public function getReceipt(string $ticketId): ?array
    {
        try {
            $receipts = $this->expo->getReceipts([$ticketId]);
            return $receipts[$ticketId] ?? null;
        } catch (\Exception $e) {
            Log::error('Failed to get receipt: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if token is valid Expo push token
     *
     * @param string $token Token to check
     * @return bool
     */
    public function isValidExpoPushToken(string $token): bool
    {
        return Expo::isExpoPushToken($token);
    }
}
