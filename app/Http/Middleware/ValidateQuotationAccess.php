<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\QuotationAccessTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates a signed access token (?token=… or Authorization: Bearer …)
 * for public quotation endpoints. Attaches verified claims to the
 * request as `quotation_token_claims` for downstream handlers.
 */
class ValidateQuotationAccess
{
    public function __construct(private readonly QuotationAccessTokenService $tokens) {}

    public function handle(Request $request, Closure $next, ?string $requiredScope = null): Response
    {
        $token = $request->bearerToken() ?? $request->query('token');
        if (! $token) {
            abort(401, 'Missing access token.');
        }

        $claims = $this->tokens->verify($token);
        if (! $claims) {
            abort(401, 'Invalid or expired access token.');
        }

        if ($requiredScope && ! in_array($requiredScope, $claims['scopes'], true)) {
            abort(403, 'Token missing required scope: ' . $requiredScope);
        }

        $request->attributes->set('quotation_token_claims', $claims);

        return $next($request);
    }
}
