<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\NovaPoshta\NovaPoshtaClient;
use App\Support\NovaPoshta\NovaPoshtaException;
use App\Support\NovaPoshta\PrintForm;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Waybills, labels and registries of the chosen orders as one PDF, opened
 * from the admin panel. The PDF comes through here so that the Nova
 * Poshta API key stays on the server.
 */
class NovaPoshtaPrintController extends Controller
{
    public function __invoke(Request $request, PrintForm $form, NovaPoshtaClient $client): Response
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('orders'))));
        $column = $form === PrintForm::ScanSheet ? 'np_scan_sheet_ref' : 'ttn_ref';

        /** @var list<string> $refs */
        $refs = Order::query()
            ->whereKey($ids)
            ->whereNotNull($column)
            ->distinct()
            ->pluck($column)
            ->all();

        abort_if($refs === [], 404);

        try {
            $pdf = $client->printout($form, $refs);
        } catch (NovaPoshtaException $exception) {
            abort(502, $exception->getMessage());
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="np-'.$form->value.'.pdf"',
        ]);
    }
}
