<?php

namespace App\Enums;

/**
 * Groups of Nova Poshta tracking codes (TrackingDocument.getStatusDocuments
 * → StatusCode) and what each means for an order.
 */
enum NpTrackingStatus: string
{
    /** The waybill exists, the parcel is not handed over yet. */
    case Created = 'created';

    case InTransit = 'in_transit';

    /** At the branch or in the parcel locker, waiting for the buyer. */
    case Arrived = 'arrived';

    case Received = 'received';

    /** The buyer refused the parcel or didn't collect it: it goes back. */
    case Refused = 'refused';

    /** Deleted or unknown to Nova Poshta: a manager has to look. */
    case Missing = 'missing';

    public static function fromCode(int $code): ?self
    {
        return match ($code) {
            1, 12 => self::Created,
            4, 5, 6, 41, 101, 104, 111, 112 => self::InTransit,
            7, 8 => self::Arrived,
            9, 10, 11, 106 => self::Received,
            102, 103, 105, 108 => self::Refused,
            2, 3 => self::Missing,
            default => null,
        };
    }

    /**
     * The order status this tracking result moves an order to; null when
     * it moves nothing.
     */
    public function orderStatus(): ?OrderStatus
    {
        return match ($this) {
            self::InTransit => OrderStatus::InTransit,
            self::Arrived => OrderStatus::Arrived,
            self::Received => OrderStatus::Delivered,
            self::Refused => OrderStatus::Refused,
            self::Created, self::Missing => null,
        };
    }
}
