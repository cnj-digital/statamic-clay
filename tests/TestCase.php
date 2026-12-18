<?php

declare(strict_types=1);

namespace Cnj\StatamicClay\Tests;

use Illuminate\Contracts\Config\Repository;
use Cnj\StatamicClay\ServiceProvider;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Stache;
use Statamic\Testing\AddonTestCase;

abstract class TestCase extends AddonTestCase
{
    protected string $addonServiceProvider = ServiceProvider::class;

    private string $tempDir = '';

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $this->tempDir = sys_get_temp_dir().'/statamic-clay-'.getmypid().'-'.bin2hex(random_bytes(4));
        File::makeDirectory($this->tempDir.'/collections', 0755, true);
        File::makeDirectory($this->tempDir.'/entries', 0755, true);
        File::makeDirectory($this->tempDir.'/trees/collections', 0755, true);
        File::makeDirectory($this->tempDir.'/revisions', 0755, true);
        File::makeDirectory($this->tempDir.'/users', 0755, true);
        File::makeDirectory($this->tempDir.'/blueprints', 0755, true);

        $app->make(Repository::class)->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $app->make(Repository::class)->set('app.url', 'https://cms.example.test');
        $app->make(Repository::class)->set('clay.storage_path', $this->tempDir.'/clay/connection.json');
        $app->make(Repository::class)->set('statamic.stache.stores.collections.directory', $this->tempDir.'/collections');
        $app->make(Repository::class)->set('statamic.stache.stores.entries.directory', $this->tempDir.'/entries');
        $app->make(Repository::class)->set('statamic.stache.stores.collection-trees.directory', $this->tempDir.'/trees/collections');
        $app->make(Repository::class)->set('statamic.stache.stores.users.directory', $this->tempDir.'/users');
        $app->make(Repository::class)->set('statamic.revisions.path', $this->tempDir.'/revisions');
        $app->make(Repository::class)->set('statamic.users.two_factor_enabled', false);
        $app->make(Repository::class)->set('statamic.editions.pro', true);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Stache::clear();
    }

    protected function tearDown(): void
    {
        if ($this->tempDir !== '' && File::isDirectory($this->tempDir)) {
            File::deleteDirectory($this->tempDir);
        }

        parent::tearDown();
    }
}
