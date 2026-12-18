<?php

declare(strict_types=1);

use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\EntryResolver;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Statamic\Entries\Entry as ConcreteEntry;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;

function seedClayCollectionAndEntry(
    string $collectionHandle = 'pages',
    string $slug = 'home',
    bool $revisions = false,
    bool $structured = false,
    bool $multisite = false,
    ?array $previewTargets = null,
): ConcreteEntry {
    if ($multisite) {
        Site::setSites([
            'en' => ['name' => 'English', 'url' => 'https://cms.example.test/en', 'locale' => 'en_US'],
            'sl' => ['name' => 'Slovenian', 'url' => 'https://cms.example.test/sl', 'locale' => 'sl_SI'],
        ]);
    }

    $collection = Collection::make($collectionHandle)
        ->routes($structured ? '{parent_uri}/{slug}' : '/{slug}')
        ->revisionsEnabled($revisions);

    if ($multisite) {
        $collection->sites(['en', 'sl']);
    }

    if ($structured) {
        $collection->structureContents(['root' => true]);
    }

    if ($previewTargets !== null) {
        $collection->previewTargets($previewTargets);
    }

    $collection->save();

    $blueprint = Blueprint::makeFromFields([
        'title' => [
            'type' => 'text',
            'display' => 'Title',
            'instructions' => 'Main entry title',
            'validate' => 'required|string|max:120',
        ],
        'hero_title' => [
            'type' => 'text',
            'display' => 'Hero Title',
            'validate' => 'nullable|string|max:80',
        ],
        'blocks' => [
            'type' => 'replicator',
            'display' => 'Blocks',
            'sets' => [
                'layout_group' => [
                    'display' => 'Layout',
                    'sets' => [
                        'hero' => [
                            'display' => 'Hero Block',
                            'fields' => [
                                ['handle' => 'heading', 'field' => ['type' => 'text']],
                                ['handle' => 'cta', 'type' => 'link'],
                                'ignored_non_array_entry',
                            ],
                        ],
                        'invalid_set_shape',
                    ],
                ],
                'cta_banner' => [
                    'display' => 'CTA Banner',
                    'fields' => [
                        ['handle' => 'label', 'field' => ['type' => 'text']],
                    ],
                ],
            ],
        ],
    ])->setHandle($collectionHandle)->setNamespace("collections.{$collectionHandle}");
    $blueprint->save();

    $entry = Entry::make()
        ->collection($collectionHandle)
        ->locale($multisite ? 'en' : Site::default()->handle())
        ->slug($slug)
        ->data([
            'title' => 'Original Title',
            'hero_title' => 'Original Hero',
        ]);
    $entry->save();

    if ($structured) {
        $tree = $collection->structure()->in($entry->locale());
        $tree->tree([['entry' => $entry->id()]]);
        $tree->save();
    }

    if ($multisite) {
        $slEntry = $entry->makeLocalization('sl');
        $slEntry->slug($slug);
        $slEntry->data([
            'title' => 'Slovenski Naslov',
            'hero_title' => 'Slovenski Hero',
        ]);
        $slEntry->save();
    }

    return $entry;
}

it('enforces master switch and bearer or header secret verification on all Clay API routes', function (): void {
    config()->set('clay.enabled', false);
    $this->getJson('/api/clay/health')->assertStatus(503);

    config()->set('clay.enabled', true);
    $this->getJson('/api/clay/health')->assertStatus(503);

    $store = resolve(ConnectionStore::class);
    $store->write(['secret' => 'super-secret-key']);

    $this->getJson('/api/clay/health')->assertUnauthorized();
    $this->getJson('/api/clay/health', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();

    $this->getJson('/api/clay/health', ['Authorization' => 'Bearer super-secret-key'])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('site_url', 'https://cms.example.test')
        ->assertJsonPath('capabilities.preview', true);

    $this->getJson('/api/clay/health', ['X-Clay-Preview-Secret' => 'super-secret-key'])
        ->assertOk()
        ->assertJsonPath('ok', true);
});

it('reads live entries and blueprints across URIs, structured pages, locales, and collection allowlists', function (): void {
    $entry = seedClayCollectionAndEntry(structured: true);
    $store = resolve(ConnectionStore::class);
    $store->write(['secret' => 'valid-secret']);

    $headers = ['Authorization' => 'Bearer valid-secret'];

    // Structured page via / and /home normalization
    $response = $this->postJson('/api/clay/entry', [
        'uri' => '/home',
    ], $headers)->assertOk();

    $response->assertJsonPath('entry_id', $entry->id())
        ->assertJsonPath('collection', 'pages')
        ->assertJsonPath('data.hero_title', 'Original Hero');

    $blueprintHandles = array_column((array) $response->json('blueprint'), 'handle');
    expect($blueprintHandles)->toContain('title', 'hero_title', 'blocks')
        ->not->toContain('slug');

    // Also resolve root "/" when entry slug is /home
    $this->postJson('/api/clay/entry', [
        'uri' => '/',
    ], $headers)->assertOk()->assertJsonPath('entry_id', $entry->id());

    // Disallowed collection returns 404
    config()->set('clay.allowed_collections', ['articles']);
    $this->postJson('/api/clay/entry', [
        'entry_id' => $entry->id(),
    ], $headers)->assertNotFound();

    // Non-array blocked_fields config falls back cleanly
    config()->set('clay.allowed_collections', ['pages']);
    config()->set('clay.blocked_fields', 'invalid');
    $this->postJson('/api/clay/entry', [
        'entry_id' => $entry->id(),
    ], $headers)->assertOk();

    // Missing entry returns 404
    $this->postJson('/api/clay/entry', [
        'uri' => '/does-not-exist',
    ], $headers)->assertNotFound();

    // Entry read disabled returns 403
    $store->write(['entry_read_enabled' => false]);
    $this->postJson('/api/clay/entry', [
        'entry_id' => $entry->id(),
    ], $headers)->assertForbidden();
});

it('localizes multi-site entries and covers EntryResolver edge helpers', function (): void {
    $entry = seedClayCollectionAndEntry(collectionHandle: 'articles', slug: 'intro', multisite: true);
    $store = resolve(ConnectionStore::class);
    $store->write(['secret' => 'valid-secret']);

    $headers = ['Authorization' => 'Bearer valid-secret'];

    $this->postJson('/api/clay/entry', [
        'entry_id' => $entry->id(),
        'site' => 'sl',
    ], $headers)
        ->assertOk()
        ->assertJsonPath('site', 'sl')
        ->assertJsonPath('data.hero_title', 'Slovenski Hero');

    // Also test non-root '/' fallback to '/home'
    $homeEntry = Entry::make()->collection('articles')->locale('en')->slug('home')->data(['title' => 'Home']);
    $homeEntry->save();

    $this->postJson('/api/clay/entry', [
        'uri' => '/',
        'site' => 'en',
    ], $headers)
        ->assertOk()
        ->assertJsonPath('entry_id', $homeEntry->id());

    // Unsaved in-memory entry exercises updatedAtIso helper
    $resolver = resolve(EntryResolver::class);
    $ephemeral = Entry::make()->collection('articles')->slug('ephemeral');
    expect($resolver->updatedAtIso($ephemeral))->toBeString();
});

it('generates ephemeral live previews with default and custom preview targets without mutating entries', function (): void {
    $entry = seedClayCollectionAndEntry(previewTargets: [
        ['label' => 'Headless', 'format' => 'https://www.example.test/api/draft?secret=abc&slug={slug}', 'refresh' => true],
    ]);

    $store = resolve(ConnectionStore::class);
    $store->write(['secret' => 'valid-secret']);

    $headers = ['Authorization' => 'Bearer valid-secret'];

    // Custom preview target with existing query string uses &
    $response = $this->postJson('/api/clay/preview', [
        'entry_id' => $entry->id(),
        'overrides' => ['hero_title' => 'Preview Title', 'slug' => 'ignored'],
    ], $headers)->assertOk();

    expect((string) $response->json('preview_url'))
        ->toContain('https://www.example.test/api/draft?secret=abc&slug=home&live-preview=');

    expect(Entry::find($entry->id())?->get('hero_title'))->toBe('Original Hero');

    // Entry with a blank preview target falls back to absoluteUrl()
    $fallbackEntry = seedClayCollectionAndEntry(
        collectionHandle: 'docs',
        slug: 'guide',
        previewTargets: [['label' => 'Blank', 'format' => '']],
    );
    $fallbackPreview = $this->postJson('/api/clay/preview', [
        'entry_id' => $fallbackEntry->id(),
        'overrides' => ['hero_title' => 'Fallback Target Preview'],
    ], $headers)->assertOk();

    expect((string) $fallbackPreview->json('preview_url'))
        ->toContain('/guide?live-preview=');

    // All-blocked overrides returns 422
    $this->postJson('/api/clay/preview', [
        'entry_id' => $entry->id(),
        'overrides' => ['slug' => 'blocked-only'],
    ], $headers)->assertUnprocessable();

    // Missing entry returns 404
    $this->postJson('/api/clay/preview', [
        'uri' => '/missing-preview-page',
        'overrides' => ['hero_title' => 'Nope'],
    ], $headers)->assertNotFound();

    // Preview disabled returns 403
    $store->write(['preview_enabled' => false]);
    $this->postJson('/api/clay/preview', [
        'entry_id' => $entry->id(),
        'overrides' => ['hero_title' => 'Blocked'],
    ], $headers)->assertForbidden();
});

it('applies validated updates, enforces conflicts and protected fields, and supports draft working copies', function (): void {
    $entry = seedClayCollectionAndEntry(revisions: false);
    $store = resolve(ConnectionStore::class);
    $store->write(['secret' => 'valid-secret']);

    $headers = ['Authorization' => 'Bearer valid-secret'];

    // Missing entry returns 404
    $this->postJson('/api/clay/apply', [
        'uri' => '/unknown',
        'overrides' => ['hero_title' => 'Updated'],
    ], $headers)->assertNotFound();

    // Protected field rejected 422
    $this->postJson('/api/clay/apply', [
        'entry_id' => $entry->id(),
        'overrides' => ['slug' => 'nope'],
    ], $headers)->assertUnprocessable();

    // Blueprint validation failure rejected 422
    $this->postJson('/api/clay/apply', [
        'entry_id' => $entry->id(),
        'overrides' => ['title' => str_repeat('a', 150)],
    ], $headers)->assertUnprocessable();

    // Draft mode rejected 422 when revisions are off
    $this->postJson('/api/clay/apply', [
        'entry_id' => $entry->id(),
        'overrides' => ['hero_title' => 'Draft Attempt'],
        'mode' => 'draft',
    ], $headers)->assertUnprocessable();

    // Conflict detected when expected_updated_at mismatches
    $this->postJson('/api/clay/apply', [
        'entry_id' => $entry->id(),
        'overrides' => ['hero_title' => 'Stale Edit'],
        'expected_updated_at' => '2000-01-01T00:00:00+00:00',
    ], $headers)
        ->assertStatus(409)
        ->assertJsonPath('conflict', true)
        ->assertJsonPath('current_values.hero_title', 'Original Hero');

    // Publish mode succeeds (with force=true) and returns previous_values
    $this->postJson('/api/clay/apply', [
        'entry_id' => $entry->id(),
        'overrides' => ['hero_title' => 'Published Hero'],
        'mode' => 'publish',
        'expected_updated_at' => '2000-01-01T00:00:00+00:00',
        'force' => true,
    ], $headers)
        ->assertOk()
        ->assertJsonPath('applied', true)
        ->assertJsonPath('mode', 'publish')
        ->assertJsonPath('previous_values.hero_title', 'Original Hero');

    expect(Entry::find($entry->id())?->get('hero_title'))->toBe('Published Hero');

    // Auto/draft mode saves Working Copy when Statamic revisions are enabled
    config()->set('statamic.revisions.enabled', true);
    $revEntry = seedClayCollectionAndEntry(collectionHandle: 'posts', slug: 'launch', revisions: true);

    $this->postJson('/api/clay/apply', [
        'entry_id' => $revEntry->id(),
        'overrides' => ['hero_title' => 'Draft Working Copy Hero'],
        'mode' => 'auto',
    ], $headers)
        ->assertOk()
        ->assertJsonPath('applied', true)
        ->assertJsonPath('mode', 'draft');

    expect(Entry::find($revEntry->id())?->hasWorkingCopy())->toBeTrue();

    // Also test explicit mode=draft
    $this->postJson('/api/clay/apply', [
        'entry_id' => $revEntry->id(),
        'overrides' => ['hero_title' => 'Explicit Draft Hero'],
        'mode' => 'draft',
    ], $headers)
        ->assertOk()
        ->assertJsonPath('mode', 'draft');

    // Apply disabled returns 403
    $store->write(['apply_enabled' => false]);
    $this->postJson('/api/clay/apply', [
        'entry_id' => $entry->id(),
        'overrides' => ['hero_title' => 'Blocked'],
    ], $headers)->assertForbidden();
});

it('handles missing blueprint and default storage path fallbacks gracefully', function (): void {
    $store = resolve(ConnectionStore::class);
    $store->write(['secret' => 'valid-secret']);

    $headers = ['Authorization' => 'Bearer valid-secret'];

    Collection::make('bare')->routes('/bare/{slug}')->save();
    $entry = Entry::make()->collection('bare')->slug('plain')->data(['title' => 'Plain']);
    $entry->save();

    // Remove auto-generated blueprint if present or mock resolver via an entry without blueprint
    $this->postJson('/api/clay/preview', [
        'entry_id' => $entry->id(),
        'overrides' => ['title' => 'Plain Preview'],
    ], $headers)
        ->assertOk()
        ->assertJsonPath('collection', 'bare');

    // Cover fallback when storage_path config is empty
    $originalPath = config('clay.storage_path');
    config()->set('clay.storage_path', '');
    expect($store->read())->toBeArray();
    config()->set('clay.storage_path', $originalPath);

    // Cover empty and corrupted encrypted storage files
    $path = (string) config('clay.storage_path');
    File::put($path, '   ');
    expect($store->read())->toBe([]);

    File::put($path, 'not-valid-encrypted-payload');
    expect($store->read())->toBe([]);

    File::put($path, Crypt::encryptString('"not-an-array"'));
    expect($store->read())->toBe([]);

    // Entry without collection/blueprint summarizes to empty blueprint array
    expect(resolve(EntryResolver::class)->summarizeBlueprint(Entry::make()))->toBe([]);
});
