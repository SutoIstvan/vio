<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Support\NovaPoshta\NovaPoshtaException;
use App\Support\NovaPoshta\ShipmentTracker;
use Illuminate\Console\Command;

class TrackNovaPoshtaShipments extends Command
{
    /**
     * @var string
     */
    protected $signature = 'np:track';

    /**
     * @var string
     */
    protected $description = 'Update the orders on their way from Nova Poshta tracking';

    public function handle(ShipmentTracker $tracker): int
    {
        try {
            $changed = $tracker->track(Order::query()->trackable()->lazyById(ShipmentTracker::BATCH));
        } catch (NovaPoshtaException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("{$changed} orders changed their status.");

        return self::SUCCESS;
    }
}
