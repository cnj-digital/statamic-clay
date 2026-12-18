<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final readonly class PairingClient
{
    public function __construct(private ConnectionStore $store) {}

    /**
     * Complete the pairing handshake with Clay by storing the secret locally and
     * sending the site URL, secret, and active capabilities to Clay's pairing endpoint.
     *
     * @param  array{
     *     preview_enabled?: bool,
     *     entry_read_enabled?: bool,
     *     apply_enabled?: bool,
     *     apply_mode?: string,
     *     project_name?: ?string,
     *     site_url?: ?string
     * }  $options
     * @return array{site_url: string, clay_url: string, secret: string, project_name: ?string}
     */
    public function pair(string $clayUrl, string $pairingToken, array $options = []): array
    {
        $normalizedClayUrl = mb_rtrim(mb_trim($clayUrl), '/');

        throw_unless($this->isValidHttpUrl($normalizedClayUrl), RuntimeException::class, 'Clay URL must be a valid http or https URL.');

        $siteUrl = is_string($options['site_url'] ?? null) && mb_trim($options['site_url']) !== ''
            ? mb_rtrim(mb_trim($options['site_url']), '/')
            : $this->store->siteUrl();

        throw_unless($this->isValidHttpUrl($siteUrl), RuntimeException::class, 'Site URL (APP_URL) must be a valid http or https URL.');

        $previousState = $this->store->read();
        $secret = $this->store->envSecret() ?? $this->store->generateSecret();
        $previousProjectName = is_string($previousState['project_name'] ?? null) ? $previousState['project_name'] : null;
        $initialProjectName = $options['project_name'] ?? $previousProjectName;

        $nextState = [
            'secret' => $secret,
            'clay_url' => $normalizedClayUrl,
            'project_name' => $initialProjectName,
            'connected_at' => now()->toIso8601String(),
            'preview_enabled' => $options['preview_enabled'] ?? $this->store->previewEnabled(),
            'entry_read_enabled' => $options['entry_read_enabled'] ?? $this->store->entryReadEnabled(),
            'apply_enabled' => $options['apply_enabled'] ?? $this->store->applyEnabled(),
            'apply_mode' => $options['apply_mode'] ?? $this->store->applyMode(),
        ];

        $this->store->write($nextState);

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->post("{$normalizedClayUrl}/api/clay/pair", [
                    'pairing_token' => mb_trim($pairingToken),
                    'site_url' => $siteUrl,
                    'secret' => $secret,
                    'capabilities' => $this->store->capabilities(),
                ]);
        } catch (Throwable $throwable) {
            $this->restoreState($previousState);

            throw new RuntimeException("Could not reach Clay at {$normalizedClayUrl}: {$throwable->getMessage()}", 0, $throwable);
        }

        if (! $response->successful()) {
            $this->restoreState($previousState);

            $detail = $response->json('message') ?? $response->json('error');
            $suffix = is_string($detail) && $detail !== '' ? " ({$detail})" : '';

            throw new RuntimeException("Clay rejected the pairing handshake with HTTP {$response->status()}{$suffix}.");
        }

        $confirmedProject = $response->json('project_name');
        $resolvedProjectName = is_string($confirmedProject) && mb_trim($confirmedProject) !== ''
            ? mb_trim($confirmedProject)
            : $initialProjectName;

        if ($resolvedProjectName !== null && $resolvedProjectName !== $initialProjectName) {
            $this->store->write(['project_name' => $resolvedProjectName]);
        }

        return [
            'site_url' => $siteUrl,
            'clay_url' => $normalizedClayUrl,
            'secret' => $secret,
            'project_name' => $resolvedProjectName,
        ];
    }

    public function isSameOrigin(?string $candidateUrl, string $baseUrl): bool
    {
        if (! is_string($candidateUrl) || mb_trim($candidateUrl) === '') {
            return false;
        }

        $a = parse_url(mb_trim($candidateUrl));
        $b = parse_url(mb_trim($baseUrl));

        if (! is_array($a) || ! is_array($b) || ! isset($a['scheme'], $a['host'], $b['scheme'], $b['host'])) {
            return false;
        }

        return mb_strtolower($a['scheme']) === mb_strtolower($b['scheme'])
            && mb_strtolower($a['host']) === mb_strtolower($b['host'])
            && ($a['port'] ?? null) === ($b['port'] ?? null);
    }

    private function isValidHttpUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        return in_array(mb_strtolower($parts['scheme']), ['http', 'https'], true);
    }

    /**
     * @param  array<string, mixed>  $previousState
     */
    private function restoreState(array $previousState): void
    {
        $this->store->clear();

        if ($previousState !== []) {
            $this->store->write($previousState);
        }
    }
}
