<?php

namespace App\Support\NovaPoshta;

/**
 * Printable forms of the Nova Poshta cabinet.
 */
enum PrintForm: string
{
    /** The express waybill, A4. */
    case Waybill = 'waybill';

    /** A 100×100 label for a thermal printer. */
    case Marking = 'marking';

    /** The registry handed over with the parcels. */
    case ScanSheet = 'scan-sheet';

    public function path(): string
    {
        return match ($this) {
            self::Waybill => 'orders/printDocument/orders[]',
            self::Marking => 'orders/printMarking100x100/orders[]',
            self::ScanSheet => 'scanSheet/printScanSheet/refs[]',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Waybill => 'ТТН',
            self::Marking => 'Маркування 100×100',
            self::ScanSheet => 'Реєстр',
        };
    }
}
