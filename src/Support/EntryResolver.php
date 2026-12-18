<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Statamic\Entries\Entry as ConcreteEntry;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\Facades\URL;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Field;
use Statamic\Sites\Site as SiteModel;
use Statamic\Structures\Page;
use Throwable;

final class EntryResolver
{
    /**
     * @param  array{
     *     entry_id?: ?string,
     *     collection?: ?string,
     *     uri?: ?string,
     *     site?: ?string
     * }  $data
     */
    public function resolve(array $data): ?ConcreteEntry
    {
        $site = is_string($data['site'] ?? null) && mb_trim($data['site']) !== '' ? mb_trim($data['site']) : null;
        $entry = $this->findEntry($data, $site);

        if (! $entry instanceof ConcreteEntry) {
            return null;
        }

        if ($site !== null && $entry->locale() !== $site) {
            $localized = $entry->in($site);

            if ($localized instanceof ConcreteEntry) {
                $entry = $localized;
            }
        }

        $collectionHandle = $entry->collectionHandle();

        if (! is_string($collectionHandle) || ! $this->isCollectionAllowed($collectionHandle)) {
            return null;
        }

        return $entry;
    }

    /**
     * @return array<string, mixed>
     */
    public function entryData(ConcreteEntry $entry): array
    {
        $raw = $entry->data();
        $items = $raw instanceof Collection ? $raw->all() : [];

        /** @var array<string, mixed> $filtered */
        $filtered = array_filter($items, is_string(...), ARRAY_FILTER_USE_KEY);

        return $filtered;
    }

    public function entryBlueprint(ConcreteEntry $entry): ?Blueprint
    {
        try {
            $blueprint = $entry->blueprint();
        } catch (Throwable) {
            return null;
        }

        return $blueprint instanceof Blueprint ? $blueprint : null;
    }

    public function isCollectionAllowed(string $collectionHandle): bool
    {
        $allowed = config('clay.allowed_collections', ['*']);

        if (! is_array($allowed) || in_array('*', $allowed, true)) {
            return true;
        }

        return in_array($collectionHandle, $allowed, true);
    }

    /**
     * @return list<string>
     */
    public function blockedFields(): array
    {
        $configured = config('clay.blocked_fields', []);

        if (! is_array($configured)) {
            return ['id', 'slug', 'blueprint', 'published', 'template', 'origin', 'mount', 'order', 'updated_at', 'updated_by'];
        }

        return array_values(array_unique(array_filter(
            $configured,
            static fn (mixed $item): bool => is_string($item) && mb_trim($item) !== '',
        )));
    }

    public function updatedAtIso(ConcreteEntry $entry): ?string
    {
        $modified = $entry->lastModified();

        return $modified instanceof CarbonInterface ? $modified->toIso8601String() : null;
    }

    public function cpUrl(ConcreteEntry $entry): ?string
    {
        $url = $entry->editUrl();

        return is_string($url) && $url !== '' ? URL::makeAbsolute($url) : null;
    }

    public function liveUrl(ConcreteEntry $entry): ?string
    {
        $url = $entry->absoluteUrl();

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * Produce a compact, AI-friendly blueprint field schema for the entry.
     *
     * @return list<array<string, mixed>>
     */
    public function summarizeBlueprint(ConcreteEntry $entry): array
    {
        $blocked = $this->blockedFields();
        $fields = [];
        $blueprint = $this->entryBlueprint($entry);

        if (! $blueprint instanceof Blueprint) {
            return [];
        }

        foreach (array_filter($blueprint->fields()->all()->all(), static fn (mixed $item): bool => $item instanceof Field) as $field) {
            $handle = $field->handle();

            if (in_array($handle, $blocked, true)) {
                continue;
            }

            $item = [
                'handle' => $handle,
                'type' => $field->type(),
                'display' => $field->display(),
            ];

            $instructions = $field->instructions();

            if (is_string($instructions) && mb_trim($instructions) !== '') {
                $item['instructions'] = mb_trim($instructions);
            }

            $sets = $field->get('sets');

            if (is_array($sets) && $sets !== []) {
                $item['sets'] = $this->summarizeSets($sets);
            }

            $fields[] = $item;
        }

        return $fields;
    }

    /**
     * @param  array{
     *     entry_id?: ?string,
     *     collection?: ?string,
     *     uri?: ?string,
     *     site?: ?string
     * }  $data
     */
    private function findEntry(array $data, ?string $site): ?ConcreteEntry
    {
        $entryId = is_string($data['entry_id'] ?? null) ? mb_trim($data['entry_id']) : '';

        if ($entryId !== '') {
            $found = Entry::find($entryId);

            if ($found instanceof ConcreteEntry) {
                return $found;
            }
        }

        $uri = is_string($data['uri'] ?? null) ? mb_trim($data['uri']) : '';
        $defaultSite = Site::default();
        $defaultHandle = $defaultSite instanceof SiteModel ? $defaultSite->handle() : null;
        $resolvedSite = $site ?? (is_string($defaultHandle) && $defaultHandle !== '' ? $defaultHandle : 'default');

        if ($uri !== '') {
            $parsedPath = parse_url($uri, PHP_URL_PATH);
            $normalized = '/'.mb_ltrim(is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : $uri, '/');
            $candidates = [$normalized];

            if ($normalized === '/home') {
                $candidates[] = '/';
            } elseif ($normalized === '/') {
                $candidates[] = '/home';
            }

            foreach ($candidates as $candidate) {
                $found = Entry::findByUri($candidate, $resolvedSite);

                if ($found instanceof Page) {
                    $found = $found->entry();
                }

                if ($found instanceof ConcreteEntry) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<mixed, mixed>  $sets
     * @return list<array<string, mixed>>
     */
    private function summarizeSets(array $sets): array
    {
        $result = [];

        foreach ($sets as $setKey => $setConfig) {
            if (! is_array($setConfig)) {
                continue;
            }

            if (isset($setConfig['sets']) && is_array($setConfig['sets'])) {
                foreach ($this->summarizeSets($setConfig['sets']) as $nested) {
                    $result[] = $nested;
                }

                continue;
            }

            $subFields = [];
            $rawFields = $setConfig['fields'] ?? [];

            if (is_array($rawFields)) {
                foreach ($rawFields as $subField) {
                    if (! is_array($subField)) {
                        continue;
                    }

                    $subHandle = is_string($subField['handle'] ?? null) ? $subField['handle'] : null;
                    $nestedField = is_array($subField['field'] ?? null) ? $subField['field'] : null;
                    $subType = is_string($nestedField['type'] ?? null)
                        ? $nestedField['type']
                        : (is_string($subField['type'] ?? null) ? $subField['type'] : 'mixed');

                    if ($subHandle !== null) {
                        $subFields[] = "{$subHandle}:{$subType}";
                    }
                }
            }

            $result[] = [
                'handle' => (string) $setKey,
                'display' => is_string($setConfig['display'] ?? null) ? $setConfig['display'] : (string) $setKey,
                'fields' => $subFields,
            ];
        }

        return $result;
    }
}
