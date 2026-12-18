<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Api;

use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\EntryResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Statamic\Entries\Entry;

final class EntryController extends Controller
{
    public function __invoke(Request $request, ConnectionStore $store, EntryResolver $resolver): JsonResponse
    {
        if (! $store->entryReadEnabled()) {
            return response()->json([
                'message' => 'Live entry inspection is disabled on this site.',
            ], 403);
        }

        $request->validate([
            'entry_id' => ['nullable', 'string', 'max:120'],
            'collection' => ['nullable', 'string', 'max:120'],
            'uri' => ['nullable', 'string', 'max:300'],
            'site' => ['nullable', 'string', 'max:40'],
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
        $visibleData = Arr::except($resolver->entryData($entry), $blocked);
        $rawTitle = $entry->get('title');

        return response()->json([
            'entry_id' => $entry->id(),
            'collection' => $entry->collectionHandle(),
            'site' => $entry->locale(),
            'uri' => $entry->uri(),
            'title' => is_string($rawTitle) ? $rawTitle : '',
            'updated_at' => $resolver->updatedAtIso($entry),
            'revisions_enabled' => $entry->revisionsEnabled(),
            'cp_url' => $resolver->cpUrl($entry),
            'live_url' => $resolver->liveUrl($entry),
            'data' => $visibleData,
            'blueprint' => $resolver->summarizeBlueprint($entry),
        ]);
    }
}
