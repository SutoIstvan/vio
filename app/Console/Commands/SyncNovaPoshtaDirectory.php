<?php

namespace App\Console\Commands;

use App\Support\NovaPoshta\DirectorySync;
use App\Support\NovaPoshta\NovaPoshtaException;
use Illuminate\Console\Command;

class SyncNovaPoshtaDirectory extends Command
{
    /**
     * @var string
     */
    protected $signature = 'np:sync-directory';

    /**
     * @var string
     */
    protected $description = 'Copy Nova Poshta cities, branches and parcel lockers into the local tables';

    public function handle(DirectorySync $sync): int
    {
        try {
            $result = $sync->run(fn (string $message) => $this->components->twoColumnDetail($message));
        } catch (NovaPoshtaException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Synced {$result['cities']} cities and {$result['warehouses']} branches and parcel lockers.");

        return self::SUCCESS;
    }
}
