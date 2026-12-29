<?php
declare(strict_types=1);

namespace SentinelDev;

/** Server-side verification for Sentinel. PHP 8.1+, no extensions beyond json. */
final class Sentinel
{
    public function __construct(
        private readonly string $secret,
        private readonly string $apiUrl = 'https://api.sentinelcaptcha.com',
        private readonly float $timeout = 5.0,
        private readonly bool $failOpen = false,
    ) {
        if ($secret === '') {
            throw new \InvalidArgumentException('secret is required');
        }
        if (!preg_match('~^https://|^http://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?(/|$)~i', $apiUrl)) {
            throw new \InvalidArgumentException('apiUrl must start with https://');
        }
    }

    /** @return array{success: bool, errors: list<string>, unavailable: bool, data: array<string, mixed>} An empty token always fails, even with failOpen. */
    public function verify(?string $token, ?string $action = null, ?string $hostname = null, int $minLevel = 1, ?int $minScore = null): array
    {
        if ($token === null || $token === '') {
            return self::result(false, ['missing-input-response']);
        }
        $body = json_encode(array_filter([
            'secret' => $this->secret, 'response' => $token, 'action' => $action, 'hostname' => $hostname, 'min_score' => $minScore,
            'idempotency_key' => bin2hex(random_bytes(16)),
        ], static fn ($v) => $v !== null), JSON_THROW_ON_ERROR);
        $context = stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: application/json\r\nUser-Agent: sentinel-verify-php/0.1",
            'content' => $body, 'timeout' => $this->timeout, 'ignore_errors' => true, 'follow_location' => 0,
        ]]);
        for ($i = 0; $i < 2; $i++) {
            $raw = @file_get_contents(rtrim($this->apiUrl, '/') . '/v1/siteverify', false, $context);
            $data = $raw === false ? null : json_decode($raw, true);
            if (!is_array($data) || !array_key_exists('success', $data) || in_array('service-unavailable', $data['error-codes'] ?? [], true)) {
                continue;
            }
            if ($data['success'] === true && empty($data['agent']) && ($data['level'] ?? 0) < $minLevel) {
                return self::result(false, ['level-too-low'], false, $data);
            }
            return self::result($data['success'] === true, $data['error-codes'] ?? [], false, $data);
        }
        return self::result($this->failOpen, ['service-unavailable'], true);
    }

    private static function result(bool $success, array $errors, bool $unavailable = false, array $data = []): array
    {
        return ['success' => $success, 'errors' => $errors, 'unavailable' => $unavailable, 'data' => $data];
    }
}
