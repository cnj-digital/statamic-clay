<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Cp;

use Cnj\StatamicClay\Support\ConnectionStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

final class ClayRotateSecretController extends Controller
{
    public function __invoke(ConnectionStore $store): RedirectResponse
    {
        if ($store->usingEnvSecret()) {
            return to_route('statamic.cp.clay.index')
                ->withErrors(['pairing' => 'CLAY_SECRET is controlled by your .env file. Update it there to rotate.']);
        }

        $store->write([
            'secret' => $store->generateSecret(),
        ]);

        return to_route('statamic.cp.clay.index')
            ->with('success', 'Generated a new Clay secret. Re-pair or update the secret in Clay.');
    }
}
