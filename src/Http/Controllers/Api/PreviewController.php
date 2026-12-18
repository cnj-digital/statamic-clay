<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Api;

use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\EntryResolver;
use Facades\Statamic\CP\LivePreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Statamic\Entries\Entry;
use Statamic\Facades\URL;

/**
 * Generates an ephemeral in-memory Statamic Live Preview token with proposed
 * field overrides for Clay. Never mutates the Stache entry or writes to disk/DB.
 */
final class PreviewController extends Controller
{
    public function __invoke(Request $request, ConnectionStore $store, EntryResolver $resolver): JsonResponse
    {
        if (! $store->previewEnabled()) {
            return response()->json([
                'message' => 'Live preview is disabled on this site.',
            ], 403);
        }

        $request->validate([
            'entry_id' => ['nullable', 'string', 'max:120'],
            'collection' => ['nullable', 'string', 'max:120'],
            'uri' => ['nullable', 'string', 'max:300'],
            'site' => ['nullable', 'string', 'max:40'],
            'overrides' => ['required', 'array', 'min:1'],
        ]);

        $entry = $resolver->resolve([
            'entry_id' => $request->string('entry_id')->trim()->value() ?: null,
            'collection' => $request->string('collection')->trim()->value() ?: null,
            'uri' => $request->string('uri')->trim()->value() ?: null,
            'site' => $request->string('site')->trim()->value() ?: null,
        ]);

        if (! $entry instanceof Entry) {
            return response()->json([
                'message' => 'Entry not found or collection is not allowed.',
            ], 404);
        }

        $blocked = $resolver->blockedFields();
        $safeOverrides = Arr::except($request->array('overrides'), $blocked);

        if ($safeOverrides === []) {
            return response()->json([
                'message' => 'No editable fields were provided in overrides.',
            ], 422);
        }

        $previewEntry = clone $entry;
        $mergedData = array_merge($resolver->entryData($entry), $safeOverrides);
        $previewEntry->data($mergedData);
        $previewEntry->setSupplement('live_preview', true);

        $token = LivePreview::tokenize(null, $previewEntry)->token();

        $targets = $previewEntry->previewTargets();
        $firstTarget = $targets instanceof Collection ? $targets->first() : null;
        $fallbackUrl = $previewEntry->absoluteUrl();
        $targetUrl = is_array($firstTarget) && is_string($firstTarget['url'] ?? null) && $firstTarget['url'] !== ''
            ? URL::makeAbsolute($firstTarget['url'])
            : (is_string($fallbackUrl) ? $fallbackUrl : '');

        $separator = str_contains($targetUrl, '?') ? '&' : '?';
        $previewUrl = sprintf('%s%slive-preview=%s&token=%s', $targetUrl, $separator, Str::random(), $token);

        return response()->json([
            'preview_url' => $previewUrl,
            'entry_id' => $previewEntry->id(),
            'collection' => $previewEntry->collectionHandle(),
            'site' => $previewEntry->locale(),
            'uri' => $previewEntry->uri(),
            'updated_at' => $resolver->updatedAtIso($entry),
            'cp_url' => $resolver->cpUrl($entry),
        ]);
    }
}
