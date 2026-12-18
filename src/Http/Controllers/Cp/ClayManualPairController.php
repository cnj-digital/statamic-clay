<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Cp;

use Cnj\StatamicClay\Support\PairingClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Throwable;

final class ClayManualPairController extends Controller
{
    public function __invoke(Request $request, PairingClient $client): RedirectResponse
    {
        $request->validate([
            'clay_url' => ['required', 'url:http,https', 'max:500'],
            'pairing_token' => ['required', 'string', 'min:16', 'max:200'],
            'site_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        $siteUrl = $request->string('site_url')->trim()->value();

        try {
            $result = $client->pair(
                $request->string('clay_url')->trim()->value(),
                $request->string('pairing_token')->trim()->value(),
                ['site_url' => $siteUrl !== '' ? $siteUrl : null],
            );
        } catch (Throwable $throwable) {
            return to_route('statamic.cp.clay.index')
                ->withErrors(['pairing' => $throwable->getMessage()]);
        }

        $label = $result['project_name'] !== null ? " ({$result['project_name']})" : '';

        return to_route('statamic.cp.clay.index')
            ->with('success', "Connected to Clay{$label}.");
    }
}
