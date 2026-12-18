<?php

declare(strict_types=1);

use Cnj\StatamicClay\ServiceProvider as ClayServiceProvider;
use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\PairingClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Statamic\CP\Navigation\Nav as CpNav;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\User;

it('manages ConnectionStore toggles, env overrides, and metadata', function (): void {
    $store = resolve(ConnectionStore::class);

    expect($store->isConnected())->toBeFalse()
        ->and($store->clayUrl())->toBeNull()
        ->and($store->projectName())->toBeNull()
        ->and($store->connectedAt())->toBeNull()
        ->and($store->previewEnabled())->toBeTrue()
        ->and($store->entryReadEnabled())->toBeTrue()
        ->and($store->applyEnabled())->toBeTrue()
        ->and($store->applyMode())->toBe('auto');

    // Invalid configured apply_mode falls back to auto
    config()->set('clay.apply_mode', 'invalid');
    expect($store->applyMode())->toBe('auto');

    // Master switch off disables all three capabilities
    config()->set('clay.enabled', false);
    expect($store->previewEnabled())->toBeFalse()
        ->and($store->entryReadEnabled())->toBeFalse()
        ->and($store->applyEnabled())->toBeFalse();
    config()->set('clay.enabled', true);

    // Env secret takes precedence over stored secret
    $store->write([
        'secret' => 'stored-secret',
        'clay_url' => 'https://clay.example.test/',
        'project_name' => 'CNJ Site',
        'connected_at' => '2026-12-18T10:00:00+00:00',
        'preview_enabled' => false,
        'entry_read_enabled' => false,
        'apply_enabled' => false,
        'apply_mode' => 'publish',
    ]);

    expect($store->secret())->toBe('stored-secret')
        ->and($store->clayUrl())->toBe('https://clay.example.test')
        ->and($store->projectName())->toBe('CNJ Site')
        ->and($store->connectedAt())->toBe('2026-12-18T10:00:00+00:00')
        ->and($store->previewEnabled())->toBeFalse()
        ->and($store->entryReadEnabled())->toBeFalse()
        ->and($store->applyEnabled())->toBeFalse()
        ->and($store->applyMode())->toBe('publish');

    config()->set('clay.secret', 'env-override-secret');
    expect($store->usingEnvSecret())->toBeTrue()
        ->and($store->secret())->toBe('env-override-secret');

    config()->set('clay.secret');
    $store->clear();
    expect($store->isConnected())->toBeFalse();
});

it('handles PairingClient validation, network rollback, rejection rollback, and origin checks', function (): void {
    $store = resolve(ConnectionStore::class);
    $client = resolve(PairingClient::class);

    expect($client->isSameOrigin(null, 'https://clay.example.test'))->toBeFalse()
        ->and($client->isSameOrigin('not-a-url', 'https://clay.example.test'))->toBeFalse()
        ->and($client->isSameOrigin('https://evil.example.test/x', 'https://clay.example.test'))->toBeFalse()
        ->and($client->isSameOrigin('https://clay.example.test:8443/x', 'https://clay.example.test'))->toBeFalse()
        ->and($client->isSameOrigin('https://clay.example.test/projects/1', 'https://clay.example.test'))->toBeTrue();

    expect(static fn (): array => $client->pair('ftp://bad.example.test', str_repeat('a', 32)))
        ->toThrow(RuntimeException::class, 'Clay URL must be a valid http or https URL.');

    expect(static fn (): array => $client->pair('not-a-url', str_repeat('a', 32)))
        ->toThrow(RuntimeException::class, 'Clay URL must be a valid http or https URL.');

    config()->set('app.url', 'not-a-url');
    expect(static fn (): array => $client->pair('https://clay.example.test', str_repeat('a', 32)))
        ->toThrow(RuntimeException::class, 'Site URL (APP_URL) must be a valid http or https URL.');
    config()->set('app.url', 'https://cms.example.test');

    // Network failure restores empty state; rejection restores previous state
    Http::fake([
        'https://clay-timeout.example.test/api/clay/pair' => static fn (): never => throw new ConnectionException('Connection timed out'),
        'https://clay-reject.example.test/api/clay/pair' => Http::response(['message' => 'Expired token'], 401),
    ]);

    expect(static fn (): array => $client->pair('https://clay-timeout.example.test', str_repeat('a', 32)))
        ->toThrow(RuntimeException::class, 'Could not reach Clay');
    expect($store->isConnected())->toBeFalse();

    $store->write(['secret' => 'existing-secret', 'project_name' => 'Old Project']);

    expect(static fn (): array => $client->pair('https://clay-reject.example.test', str_repeat('a', 32)))
        ->toThrow(RuntimeException::class, 'HTTP 401 (Expired token)');
    expect($store->secret())->toBe('existing-secret')
        ->and($store->projectName())->toBe('Old Project');
});

it('handles CP settings, manual pairing, secret rotation, disconnect, 1-click connect, nav, and CLI command', function (): void {
    $super = User::make()->email('super@example.test')->makeSuper();
    $super->save();

    // CP settings index + Nav::extend registration under Tools (AddonTestCase stubs Nav, so exercise the real instance)
    $this->actingAs($super);
    Nav::swap(new CpNav);
    (new ClayServiceProvider($this->app))->bootAddon();
    $navTree = Nav::build(false);
    $toolsSection = $navTree->firstWhere('display', 'Tools');
    $clayItem = is_array($toolsSection)
        ? $toolsSection['items']->first(static fn (mixed $item): bool => is_object($item) && method_exists($item, 'display') && $item->display() === 'Clay')
        : null;
    expect($navTree)->toBeInstanceOf(Collection::class)
        ->and($clayItem)->not->toBeNull()
        ->and($clayItem->svg())->toContain('<svg')
        ->and($clayItem->svg())->toContain('M17.58 6.6');

    $this->actingAs($super)
        ->get(cp_route('clay.index'))
        ->assertOk()
        ->assertSee('Clay Integration')
        ->assertSee('clay-cp-styles', false)
        ->assertSee('clay-grad-settings', false);

    // CP settings update
    $this->actingAs($super)
        ->post(cp_route('clay.settings.update'), [
            'preview_enabled' => '1',
            'entry_read_enabled' => '0',
            'apply_enabled' => '1',
            'apply_mode' => 'publish',
        ])
        ->assertRedirect(cp_route('clay.index'));

    $store = resolve(ConnectionStore::class);
    expect($store->previewEnabled())->toBeTrue()
        ->and($store->entryReadEnabled())->toBeFalse()
        ->and($store->applyEnabled())->toBeTrue()
        ->and($store->applyMode())->toBe('publish');

    // CP manual pair success & failure
    Http::fake([
        'https://clay.example.test/api/clay/pair' => Http::sequence()
            ->push(['paired' => true, 'project_name' => 'CNJ Website'], 200)
            ->push(['message' => 'Bad token'], 401)
            ->push(['paired' => true, 'project_name' => 'CNJ Website'], 200)
            ->push(['paired' => true], 200)
            ->push(['message' => 'Token expired'], 401)
            ->push(['paired' => true, 'project_name' => 'CLI Site'], 200)
            ->push(['paired' => true, 'project_name' => 'Env Site'], 200)
            ->push(['message' => 'CLI rejected'], 401),
    ]);

    $this->actingAs($super)
        ->post(cp_route('clay.pair'), [
            'clay_url' => 'https://clay.example.test',
            'pairing_token' => str_repeat('p', 32),
            'site_url' => 'https://cms.example.test',
        ])
        ->assertRedirect(cp_route('clay.index'))
        ->assertSessionHas('success');

    $this->actingAs($super)
        ->post(cp_route('clay.pair'), [
            'clay_url' => 'https://clay.example.test',
            'pairing_token' => str_repeat('p', 32),
        ])
        ->assertRedirect(cp_route('clay.index'))
        ->assertSessionHasErrors('pairing');

    // Secret rotation (stored vs env)
    $oldSecret = $store->secret();
    $this->actingAs($super)
        ->post(cp_route('clay.rotate'))
        ->assertRedirect(cp_route('clay.index'))
        ->assertSessionHas('success');
    expect($store->secret())->not->toBe($oldSecret);

    config()->set('clay.secret', 'env-managed-secret');
    $this->actingAs($super)
        ->post(cp_route('clay.rotate'))
        ->assertRedirect(cp_route('clay.index'))
        ->assertSessionHasErrors('pairing');
    config()->set('clay.secret');

    // Disconnect
    $this->actingAs($super)
        ->post(cp_route('clay.disconnect'))
        ->assertRedirect(cp_route('clay.index'));
    expect($store->isConnected())->toBeFalse();

    // 1-click CP connect: missing params redirects to settings
    $this->actingAs($super)
        ->get(cp_route('clay.connect.show'))
        ->assertRedirect(cp_route('clay.index'))
        ->assertSessionHasErrors('pairing');

    // 1-click CP connect: valid params & return_url with existing query
    $this->actingAs($super)
        ->get(cp_route('clay.connect.show', [
            'clay_url' => 'https://clay.example.test',
            'token' => str_repeat('t', 32),
            'project' => 'CNJ Website',
            'return_url' => 'https://clay.example.test/projects/1?tab=settings',
        ]))
        ->assertOk()
        ->assertSee('Connect this site to Clay?')
        ->assertSee('clay-cp-styles', false)
        ->assertSee('clay-grad-connect', false);

    $this->actingAs($super)
        ->post(cp_route('clay.connect.store'), [
            'clay_url' => 'https://clay.example.test',
            'token' => str_repeat('t', 32),
            'project_name' => 'CNJ Website',
            'return_url' => 'https://clay.example.test/projects/1?tab=settings',
            'site_url' => 'https://cms.example.test',
            'preview_enabled' => '1',
            'entry_read_enabled' => '1',
            'apply_enabled' => '1',
            'apply_mode' => 'auto',
        ])
        ->assertRedirect('https://clay.example.test/projects/1?tab=settings&clay_connected=1');

    // 1-click CP connect without return_url redirects to CP index
    $this->actingAs($super)
        ->post(cp_route('clay.connect.store'), [
            'clay_url' => 'https://clay.example.test',
            'token' => str_repeat('t', 32),
            'apply_mode' => 'auto',
        ])
        ->assertRedirect(cp_route('clay.index'))
        ->assertSessionHas('success');

    // 1-click CP connect failure flashes error back
    $this->actingAs($super)
        ->post(cp_route('clay.connect.store'), [
            'clay_url' => 'https://clay.example.test',
            'token' => str_repeat('t', 32),
            'apply_mode' => 'auto',
        ])
        ->assertSessionHasErrors('pairing');

    // CLI command: invalid mode, stored secret success, env secret success, failure
    $this->artisan('clay:connect', [
        'clay_url' => 'https://clay.example.test',
        'token' => str_repeat('c', 32),
        '--mode' => 'invalid',
    ])->assertFailed();

    $this->artisan('clay:connect', [
        'clay_url' => 'https://clay.example.test',
        'token' => str_repeat('c', 32),
        '--url' => 'https://cms.example.test',
    ])->assertSuccessful();

    config()->set('clay.secret', 'env-cli-secret');
    $this->artisan('clay:connect', [
        'clay_url' => 'https://clay.example.test',
        'token' => str_repeat('c', 32),
    ])->assertSuccessful();
    config()->set('clay.secret');

    $this->artisan('clay:connect', [
        'clay_url' => 'https://clay.example.test',
        'token' => str_repeat('c', 32),
    ])->assertFailed();
});
