<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Quotation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Issues + verifies access tokens that gate the public quotation
 * endpoints (`/public`, `/accept`).
 *
 * Phase 0 implementation: compact `<base64url(payload)>.<hex(hmac)>`
 * tokens. The payload is `{u: uuid, s: scopes, e: expires_at}` JSON.
 * HMAC-SHA256 signed with config('quotations.access_token_key') —
 * defaults to APP_KEY when not configured.
 *
 * Phase 1 (planned): swap to RFC 7519 JWT with `lcobucci/jwt`, and add
 * a revocation cache keyed by jti. The interface here is stable.
 */
class QuotationAccessTokenService
{
    public function __construct(
        private readonly ?string $signingKey = null,
        private readonly int $defaultTtl = 60 * 60 * 24 * 30, // 30 days
    ) {}

    /**
     * @param  list<string>  $scopes  e.g. ['view'] or ['view','accept']
     */
    public function issue(Quotation $quotation, array $scopes, ?int $ttlSeconds = null): string
    {
        $ttl = $ttlSeconds ?? $this->defaultTtl;
        $payload = [
            'u' => $quotation->uuid,
            's' => array_values($scopes),
            'e' => Carbon::now()->addSeconds($ttl)->getTimestamp(),
        ];
        $body = $this->base64UrlEncode((string) json_encode($payload));
        $sig = hash_hmac('sha256', $body, $this->key());

        return $body . '.' . $sig;
    }

    /** @return array{quotation_uuid:string, scopes:list<string>}|null */
    public function verify(string $token): ?array
    {
        if (! str_contains($token, '.')) {
            return null;
        }
        [$body, $sig] = explode('.', $token, 2);

        $expected = hash_hmac('sha256', $body, $this->key());
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $decoded = json_decode($this->base64UrlDecode($body), true);
        if (! is_array($decoded) || ! isset($decoded['u'], $decoded['s'], $decoded['e'])) {
            return null;
        }

        if ((int) $decoded['e'] < Carbon::now()->getTimestamp()) {
            return null;
        }

        return [
            'quotation_uuid' => (string) $decoded['u'],
            'scopes' => array_values(array_map('strval', (array) $decoded['s'])),
        ];
    }

    public function revoke(string $token): void
    {
        // Phase 1: write {jti -> exp} to cache. Phase 0: tokens expire by ttl.
    }

    /**
     * Build the public-share URL embedded in the published-quotation
     * email. Uses the configured app URL so the link works behind a
     * reverse proxy.
     */
    public function publicViewUrl(Quotation $quotation, ?int $ttlSeconds = null): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $token = $this->issue($quotation, ['view', 'accept'], $ttlSeconds);

        return $base . '/api/quotations/' . $quotation->uuid . '/public?token=' . urlencode($token);
    }

    private function key(): string
    {
        $configured = $this->signingKey
            ?? (string) config('quotations.access_token_key', '')
            ?: (string) config('app.key', '');

        // Strip Laravel's "base64:" prefix when present.
        if (str_starts_with($configured, 'base64:')) {
            $configured = (string) base64_decode(substr($configured, 7), true);
        }

        if ($configured === '') {
            // Last-resort fallback so token issuance/verification still work
            // in fresh environments (tests). Real deployments must set APP_KEY.
            $configured = 'sba-quotations-dev-key';
        }

        return $configured;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $padded = $data . str_repeat('=', (4 - strlen($data) % 4) % 4);

        return (string) base64_decode(strtr($padded, '-_', '+/'), true);
    }
}
