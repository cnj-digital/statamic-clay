<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Commands;

use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\PairingClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Description('Pair this Statamic site with Clay and exchange an encrypted API secret automatically.')]
#[Signature('clay:connect
        {clay_url : Base URL of your Clay instance (e.g. https://clay.example.com)}
        {token : One-time pairing token generated in Clay Project Settings}
        {--url= : Public URL of this Statamic site (defaults to APP_URL)}
        {--no-preview : Disable live preview}
        {--no-entry-read : Disable live entry inspection}
        {--no-apply : Disable remote CMS apply}
        {--mode=auto : Apply mode (auto, draft, publish)}')]
final class ConnectCommand extends Command
{
    public function handle(PairingClient $client, ConnectionStore $store): int
    {
        $rawClayUrl = $this->argument('clay_url');
        $rawToken = $this->argument('token');
        $rawMode = $this->option('mode');
        $siteUrl = $this->option('url');

        $clayUrl = is_string($rawClayUrl) ? $rawClayUrl : '';
        $token = is_string($rawToken) ? $rawToken : '';
        $mode = is_string($rawMode) ? $rawMode : 'auto';

        if (! in_array($mode, ['auto', 'draft', 'publish'], true)) {
            $this->error('Invalid --mode value. Use auto, draft, or publish.');

            return self::FAILURE;
        }

        try {
            $result = $client->pair($clayUrl, $token, [
                'site_url' => is_string($siteUrl) && mb_trim($siteUrl) !== '' ? mb_trim($siteUrl) : null,
                'preview_enabled' => ! (bool) $this->option('no-preview'),
                'entry_read_enabled' => ! (bool) $this->option('no-entry-read'),
                'apply_enabled' => ! (bool) $this->option('no-apply'),
                'apply_mode' => $mode,
            ]);
        } catch (Throwable $throwable) {
            $this->error($throwable->getMessage());

            return self::FAILURE;
        }

        $project = $result['project_name'] !== null ? " ({$result['project_name']})" : '';
        $this->info("Connected {$result['site_url']} to Clay{$project}.");

        if ($store->usingEnvSecret()) {
            $this->line('Using CLAY_SECRET from your environment.');
        } else {
            $this->line('Encrypted connection saved to storage/app/clay/connection.json.');
        }

        return self::SUCCESS;
    }
}
