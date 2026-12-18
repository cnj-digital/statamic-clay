<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Cp;

use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\PairingClient;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Throwable;

final class ClayConnectController extends Controller
{
    public function show(Request $request, ConnectionStore $store, PairingClient $client, ViewFactory $views): View|RedirectResponse
    {
        $clayUrl = is_string($request->query('clay_url')) ? mb_rtrim(mb_trim($request->query('clay_url')), '/') : '';
        $token = is_string($request->query('token')) ? mb_trim($request->query('token')) : '';
        $projectName = is_string($request->query('project')) ? mb_trim($request->query('project')) : '';
        $returnUrl = is_string($request->query('return_url')) ? mb_trim($request->query('return_url')) : null;

        if ($clayUrl === '' || $token === '' || (! str_starts_with($clayUrl, 'http://') && ! str_starts_with($clayUrl, 'https://'))) {
            return to_route('statamic.cp.clay.index')
                ->withErrors(['pairing' => 'Missing or invalid Clay pairing parameters. Start the connection again from Clay.']);
        }

        $safeReturnUrl = $client->isSameOrigin($returnUrl, $clayUrl) ? $returnUrl : null;

        return $views->file(__DIR__.'/../../../../resources/views/cp/connect.blade.php', [
            'clayUrl' => $clayUrl,
            'token' => $token,
            'projectName' => $projectName !== '' ? $projectName : null,
            'returnUrl' => $safeReturnUrl,
            'siteUrl' => $store->siteUrl(),
            'capabilities' => $store->capabilities(),
            'usingEnvSecret' => $store->usingEnvSecret(),
        ]);
    }

    public function store(Request $request, PairingClient $client): RedirectResponse
    {
        $request->validate([
            'clay_url' => ['required', 'url:http,https', 'max:500'],
            'token' => ['required', 'string', 'min:16', 'max:200'],
            'project_name' => ['nullable', 'string', 'max:120'],
            'return_url' => ['nullable', 'url:http,https', 'max:600'],
            'site_url' => ['nullable', 'url:http,https', 'max:500'],
            'preview_enabled' => ['nullable', 'boolean'],
            'entry_read_enabled' => ['nullable', 'boolean'],
            'apply_enabled' => ['nullable', 'boolean'],
            'apply_mode' => ['required', 'string', 'in:auto,draft,publish'],
        ]);

        $clayUrl = $request->string('clay_url')->trim()->value();
        $token = $request->string('token')->trim()->value();
        $projectName = $request->string('project_name')->trim()->value();
        $returnUrl = $request->string('return_url')->trim()->value();
        $siteUrl = $request->string('site_url')->trim()->value();
        $applyMode = $request->string('apply_mode')->trim()->value();

        try {
            $client->pair($clayUrl, $token, [
                'project_name' => $projectName !== '' ? $projectName : null,
                'site_url' => $siteUrl !== '' ? $siteUrl : null,
                'preview_enabled' => $request->boolean('preview_enabled'),
                'entry_read_enabled' => $request->boolean('entry_read_enabled'),
                'apply_enabled' => $request->boolean('apply_enabled'),
                'apply_mode' => $applyMode,
            ]);
        } catch (Throwable $throwable) {
            return back()
                ->withInput()
                ->withErrors(['pairing' => $throwable->getMessage()]);
        }

        if ($returnUrl !== '' && $client->isSameOrigin($returnUrl, $clayUrl)) {
            $separator = str_contains($returnUrl, '?') ? '&' : '?';

            return redirect()->away("{$returnUrl}{$separator}clay_connected=1");
        }

        return to_route('statamic.cp.clay.index')
            ->with('success', 'Connected to Clay.');
    }
}
