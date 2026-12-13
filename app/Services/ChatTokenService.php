<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use RuntimeException;

final class ChatTokenService
{
    public function issue(User $user): string
    {
        $secret = config('lostlink.chat_secret');

        if (empty($secret)) {
            throw new RuntimeException('CHAT_SOCKET_SECRET is not set.');
        }

        $payload = $this->base64Url((string) json_encode([
            'uid' => $user->id,
            'exp' => now()->addSeconds(60)->timestamp,
        ], JSON_THROW_ON_ERROR));

        $signature = $this->base64Url(hash_hmac('sha256', $payload, (string) $secret, true));

        return $payload.'.'.$signature;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
