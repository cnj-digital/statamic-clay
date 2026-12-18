<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Statamic\Statamic;
use Throwable;

final class ConnectionStore
{
    public const string ADDON_VERSION = '1.0.0';

    /**
     * @return array<string, mixed>
     */
    public function read(): array
    {
        $path = $this->storagePath();

        if (! File::exists($path)) {
            return [];
        }

        try {
            $raw = File::get($path);

            if (mb_trim($raw) === '') {
                return [];
            }

            $decrypted = Crypt::decryptString($raw);
            $decoded = json_decode($decrypted, true, 16, JSON_THROW_ON_ERROR);

            if (! is_array($decoded)) {
                return [];
            }

            /** @var array<string, mixed> $filtered */
            $filtered = array_filter($decoded, is_string(...), ARRAY_FILTER_USE_KEY);

            return $filtered;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function write(array $data): void
    {
        $path = $this->storagePath();
        $directory = dirname($path);

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $merged = array_merge($this->read(), $data);
        $encrypted = Crypt::encryptString(json_encode($merged, JSON_THROW_ON_ERROR));

        File::put($path, $encrypted);
    }

    public function clear(): void
    {
        $path = $this->storagePath();

        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public function isEnabled(): bool
    {
        return (bool) config('clay.enabled', true);
    }

    public function envSecret(): ?string
    {
        $secret = config('clay.secret');

        return is_string($secret) && mb_trim($secret) !== '' ? mb_trim($secret) : null;
    }

    public function usingEnvSecret(): bool
    {
        return $this->envSecret() !== null;
    }

    public function secret(): ?string
    {
        $env = $this->envSecret();

        if ($env !== null) {
            return $env;
        }

        $stored = $this->read()['secret'] ?? null;

        return is_string($stored) && mb_trim($stored) !== '' ? mb_trim($stored) : null;
    }

    public function isConnected(): bool
    {
        return $this->secret() !== null;
    }

    public function clayUrl(): ?string
    {
        $value = $this->read()['clay_url'] ?? null;

        return is_string($value) && mb_trim($value) !== '' ? mb_rtrim(mb_trim($value), '/') : null;
    }

    public function projectName(): ?string
    {
        $value = $this->read()['project_name'] ?? null;

        return is_string($value) && mb_trim($value) !== '' ? mb_trim($value) : null;
    }

    public function connectedAt(): ?string
    {
        $value = $this->read()['connected_at'] ?? null;

        return is_string($value) && mb_trim($value) !== '' ? mb_trim($value) : null;
    }

    public function previewEnabled(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $stored = $this->read();

        if (array_key_exists('preview_enabled', $stored)) {
            return (bool) $stored['preview_enabled'];
        }

        return (bool) config('clay.preview_enabled', true);
    }

    public function entryReadEnabled(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $stored = $this->read();

        if (array_key_exists('entry_read_enabled', $stored)) {
            return (bool) $stored['entry_read_enabled'];
        }

        return (bool) config('clay.entry_read_enabled', true);
    }

    public function applyEnabled(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $stored = $this->read();

        if (array_key_exists('apply_enabled', $stored)) {
            return (bool) $stored['apply_enabled'];
        }

        return (bool) config('clay.apply_enabled', true);
    }

    public function applyMode(): string
    {
        $stored = $this->read();
        $configured = config('clay.apply_mode', 'auto');
        $fallback = is_string($configured) ? $configured : 'auto';
        $mode = is_string($stored['apply_mode'] ?? null) ? $stored['apply_mode'] : $fallback;

        return in_array($mode, ['auto', 'draft', 'publish'], true) ? $mode : 'auto';
    }

    public function generateSecret(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function siteUrl(): string
    {
        $appUrl = config('app.url');

        return is_string($appUrl) ? mb_rtrim(mb_trim($appUrl), '/') : '';
    }

    /**
     * @return array{
     *     addon_version: string,
     *     statamic_version: string,
     *     enabled: bool,
     *     preview: bool,
     *     entry_read: bool,
     *     apply: bool,
     *     apply_mode: string,
     *     revisions: bool,
     *     git: bool
     * }
     */
    public function capabilities(): array
    {
        $version = Statamic::version();

        return [
            'addon_version' => self::ADDON_VERSION,
            'statamic_version' => is_string($version) && $version !== '' ? $version : '6.x',
            'enabled' => $this->isEnabled(),
            'preview' => $this->previewEnabled(),
            'entry_read' => $this->entryReadEnabled(),
            'apply' => $this->applyEnabled(),
            'apply_mode' => $this->applyMode(),
            'revisions' => (bool) config('statamic.revisions.enabled', false),
            'git' => (bool) config('statamic.git.enabled', false),
        ];
    }

    private function storagePath(): string
    {
        $configured = config('clay.storage_path');

        return is_string($configured) && $configured !== ''
            ? $configured
            : storage_path('app/clay/connection.json');
    }
}
