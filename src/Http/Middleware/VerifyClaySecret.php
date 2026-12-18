<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Middleware;

use Closure;
use Cnj\StatamicClay\Support\ConnectionStore;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class VerifyClaySecret
{
    public function __construct(private ConnectionStore $store) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->store->isEnabled()) {
            return response()->json([
                'message' => 'Clay integration is disabled on this site.',
            ], 503);
        }

        $expected = $this->store->secret();

        if ($expected === null) {
            return response()->json([
                'message' => 'Clay is not connected on this site yet.',
            ], 503);
        }

        $provided = $request->bearerToken() ?: (string) $request->header('X-Clay-Preview-Secret', '');

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized Clay secret.',
            ], 401);
        }

        return $next($request);
    }
}
