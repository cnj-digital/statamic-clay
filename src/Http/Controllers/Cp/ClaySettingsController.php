<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Cp;

use Cnj\StatamicClay\Support\ConnectionStore;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class ClaySettingsController extends Controller
{
    public function index(ConnectionStore $store, ViewFactory $views): View
    {
        return $views->file(__DIR__.'/../../../../resources/views/cp/settings.blade.php', [
            'connected' => $store->isConnected(),
            'usingEnvSecret' => $store->usingEnvSecret(),
            'clayUrl' => $store->clayUrl(),
            'projectName' => $store->projectName(),
            'connectedAt' => $store->connectedAt(),
            'secret' => $store->secret(),
            'capabilities' => $store->capabilities(),
            'siteUrl' => $store->siteUrl(),
        ]);
    }

    public function update(Request $request, ConnectionStore $store): RedirectResponse
    {
        $request->validate([
            'preview_enabled' => ['nullable', 'boolean'],
            'entry_read_enabled' => ['nullable', 'boolean'],
            'apply_enabled' => ['nullable', 'boolean'],
            'apply_mode' => ['required', 'string', 'in:auto,draft,publish'],
        ]);

        $store->write([
            'preview_enabled' => $request->boolean('preview_enabled'),
            'entry_read_enabled' => $request->boolean('entry_read_enabled'),
            'apply_enabled' => $request->boolean('apply_enabled'),
            'apply_mode' => $request->string('apply_mode')->trim()->value(),
        ]);

        return to_route('statamic.cp.clay.index')
            ->with('success', 'Clay settings saved.');
    }

    public function destroy(ConnectionStore $store): RedirectResponse
    {
        $store->clear();

        return to_route('statamic.cp.clay.index')
            ->with('success', 'Disconnected from Clay.');
    }
}
