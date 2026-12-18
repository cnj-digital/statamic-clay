<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Api;

use Cnj\StatamicClay\Support\ConnectionStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class HealthController extends Controller
{
    public function __invoke(ConnectionStore $store): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'site_url' => $store->siteUrl(),
            'capabilities' => $store->capabilities(),
        ]);
    }
}
