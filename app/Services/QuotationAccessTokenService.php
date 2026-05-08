<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Quotation;

/**
 * Issues + verifies signed access tokens that let an unauthenticated
 * recipient view / accept a published quotation via a public link.
 *
 * Tokens are short-lived JWTs signed with ACCESS_TOKEN_SIGNING_KEY.
 * Replaces the legacy uuid-in-URL pattern with revocable, scoped tokens.
 */
class QuotationAccessTokenService
{
    /** @param  list<string>  $scopes  e.g. ['view'], ['view','accept'] */
    public function issue(Quotation $quotation, array $scopes, ?int $ttlSeconds = null): string
    {
        // TODO: build JWT { sub: uuid, scopes, exp } signed with HS256.
        throw new \LogicException('Not implemented');
    }

    /** @return array{quotation_uuid:string, scopes:list<string>}|null */
    public function verify(string $token): ?array
    {
        // TODO: decode + validate signature/exp, return claims or null.
        throw new \LogicException('Not implemented');
    }

    public function revoke(string $token): void
    {
        // TODO: add jti to revocation cache until exp.
        throw new \LogicException('Not implemented');
    }
}
