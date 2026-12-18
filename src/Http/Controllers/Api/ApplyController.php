<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Http\Controllers\Api;

use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\EntryResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Statamic\Contracts\Revisions\Revision;
use Statamic\Entries\Entry;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Fields;

final class ApplyController extends Controller
{
    public function __invoke(Request $request, ConnectionStore $store, EntryResolver $resolver): JsonResponse
    {
        if (! $store->applyEnabled()) {
            return response()->json([
                'message' => 'Remote CMS editing is disabled on this site.',
            ], 403);
        }

        $request->validate([
            'entry_id' => ['nullable', 'string', 'max:120'],
            'collection' => ['nullable', 'string', 'max:120'],
            'uri' => ['nullable', 'string', 'max:300'],
            'site' => ['nullable', 'string', 'max:40'],
            'overrides' => ['required', 'array', 'min:1'],
            'mode' => ['nullable', 'string', 'in:auto,draft,publish'],
            'expected_updated_at' => ['nullable', 'string', 'max:60'],
            'force' => ['nullable', 'boolean'],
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

        /** @var array<string, mixed> $overrides */
        $overrides = array_filter($request->array('overrides'), is_string(...), ARRAY_FILTER_USE_KEY);
        $blocked = $resolver->blockedFields();
        $attemptedBlocked = array_values(array_intersect(array_keys($overrides), $blocked));

        if ($attemptedBlocked !== []) {
            return response()->json([
                'message' => 'Cannot modify protected fields: '.implode(', ', $attemptedBlocked).'.',
                'blocked_fields' => $attemptedBlocked,
            ], 422);
        }

        $currentUpdatedAt = $resolver->updatedAtIso($entry);
        $expectedUpdatedAt = $request->string('expected_updated_at')->trim()->value() ?: null;
        $force = $request->boolean('force');

        if (! $force && $expectedUpdatedAt !== null && $currentUpdatedAt !== null && $expectedUpdatedAt !== $currentUpdatedAt) {
            $currentValues = [];

            foreach (array_keys($overrides) as $key) {
                $currentValues[$key] = $entry->get($key);
            }

            return response()->json([
                'message' => 'This entry was modified in Statamic after the preview was created.',
                'conflict' => true,
                'updated_at' => $currentUpdatedAt,
                'current_values' => $currentValues,
            ], 409);
        }

        $existingData = $resolver->entryData($entry);
        $previousValues = [];

        foreach (array_keys($overrides) as $key) {
            $previousValues[$key] = Arr::get($existingData, $key);
        }

        $mergedData = array_merge($existingData, $overrides);

        $blueprint = $resolver->entryBlueprint($entry);

        if ($blueprint instanceof Blueprint) {
            try {
                $fields = $blueprint->fields()->addValues($mergedData);

                if ($fields instanceof Fields) {
                    $fields->validate();
                }
            } catch (ValidationException $validationException) {
                return response()->json([
                    'message' => 'Blueprint validation failed for the proposed CMS changes.',
                    'errors' => $validationException->errors(),
                ], 422);
            }
        }

        $modeInput = $request->string('mode')->trim()->value();
        $requestedMode = $modeInput !== '' ? $modeInput : $store->applyMode();
        $revisionsEnabled = $entry->revisionsEnabled();

        if ($requestedMode === 'draft' && ! $revisionsEnabled) {
            return response()->json([
                'message' => 'Draft mode requires Statamic Revisions to be enabled for this collection.',
            ], 422);
        }

        $resolvedMode = match ($requestedMode) {
            'draft' => 'draft',
            'publish' => 'publish',
            default => $revisionsEnabled ? 'draft' : 'publish',
        };

        if ($resolvedMode === 'draft') {
            $draftEntry = clone $entry;
            $draftEntry->data($mergedData);
            $workingCopy = $draftEntry->makeWorkingCopy();

            if ($workingCopy instanceof Revision) {
                $workingCopy->save();
            }
        } else {
            $entry->data($mergedData);
            $entry->save();
        }

        return response()->json([
            'applied' => true,
            'mode' => $resolvedMode,
            'entry_id' => $entry->id(),
            'collection' => $entry->collectionHandle(),
            'site' => $entry->locale(),
            'uri' => $entry->uri(),
            'updated_at' => $resolver->updatedAtIso($entry),
            'previous_values' => $previousValues,
            'applied_values' => $overrides,
            'cp_url' => $resolver->cpUrl($entry),
            'live_url' => $resolver->liveUrl($entry),
        ]);
    }
}
