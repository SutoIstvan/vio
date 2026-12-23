<?php

namespace App\Support\NovaPoshta;

use App\Enums\NpTrackingStatus;
use App\Models\Order;
use App\Support\Orders\InvalidOrderTransition;
use App\Support\Orders\OrderStateMachine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Asks Nova Poshta where the parcels are and moves the orders along:
 * in transit, at the branch, received, refused. A status that would move
 * an order backwards is only recorded, never applied.
 */
class ShipmentTracker
{
    /** Waybills per request: the API's limit. */
    public const int BATCH = 100;

    public function __construct(protected NovaPoshtaClient $client, protected OrderStateMachine $stateMachine) {}

    /**
     * @param  iterable<Order>  $orders  orders with a waybill
     * @return int orders whose status changed
     *
     * @throws NovaPoshtaException
     */
    public function track(iterable $orders): int
    {
        $changed = 0;
        $batch = [];

        foreach ($orders as $order) {
            if ($order->ttn !== null) {
                $batch[] = $order;
            }

            if (count($batch) === self::BATCH) {
                $changed += $this->trackBatch($batch);
                $batch = [];
            }
        }

        return $batch === [] ? $changed : $changed + $this->trackBatch($batch);
    }

    /**
     * @param  list<Order>  $orders
     */
    protected function trackBatch(array $orders): int
    {
        // The recipient's phone unlocks the full status (Nova Poshta hides details without it).
        $documents = $this->client->call('TrackingDocument', 'getStatusDocuments', [
            'Documents' => array_map(fn (Order $order): array => [
                'DocumentNumber' => $order->ttn,
                'Phone' => ltrim($order->phone, '+'),
            ], $orders),
        ]);

        $byNumber = [];

        foreach ($documents as $document) {
            $byNumber[(string) ($document['Number'] ?? '')] = $document;
        }

        $changed = 0;

        foreach ($orders as $order) {
            $document = $byNumber[$order->ttn] ?? null;

            if ($document !== null && $this->apply($order, $document)) {
                $changed++;
            }
        }

        return $changed;
    }

    /**
     * @param  array<string, mixed>  $document
     * @return bool whether the order status changed
     */
    protected function apply(Order $order, array $document): bool
    {
        $code = (int) ($document['StatusCode'] ?? 0);
        $text = is_string($document['Status'] ?? null) ? $document['Status'] : null;

        $order->forceFill([
            'np_status_code' => $code,
            'np_status_text' => $text,
            'np_status_updated_at' => CarbonImmutable::now(),
        ])->save();

        $tracking = NpTrackingStatus::fromCode($code);

        if ($tracking === NpTrackingStatus::Missing) {
            Log::warning('Nova Poshta does not know the waybill of an order', [
                'order' => $order->number,
                'ttn' => $order->ttn,
                'status' => $text,
            ]);
        }

        $status = $tracking?->orderStatus();

        if ($status === null || $status === $order->status || ! $order->status->canChangeTo($status)) {
            return false;
        }

        try {
            $this->stateMachine->transition($order, $status, 'Нова пошта: '.($text ?? $code));
        } catch (InvalidOrderTransition) {
            // Changed by a manager meanwhile.
            return false;
        }

        return true;
    }
}
