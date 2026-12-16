<?php

namespace Tests\Support;

use App\Services\BmkgNowcast;
use App\Services\BmkgNowcastSnapshot;
use Illuminate\Support\Facades\File;

trait UsesIsolatedNowcastStorage
{
    protected function refreshNowcast(): string
    {
        $this->assertIsolatedTestStorage();

        return app(BmkgNowcast::class)->refresh(app(BmkgNowcastSnapshot::class));
    }

    protected function publishNowcast(array $snapshot): void
    {
        $this->assertIsolatedTestStorage();
        $store = app(BmkgNowcastSnapshot::class);
        $store->withRefreshLock(function () use ($store, $snapshot) {
            $store->publish($snapshot);

            return 'complete';
        });
    }
}
