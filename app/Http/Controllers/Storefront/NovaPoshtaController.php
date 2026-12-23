<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\DeliveryMethod;
use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\NpCity;
use App\Models\NpWarehouse;
use App\Support\Cart\CartPricing;
use App\Support\Cart\CurrentCart;
use App\Support\NovaPoshta\DeliveryEstimate;
use App\Support\NovaPoshta\DirectorySearch;
use App\Support\NovaPoshta\NovaPoshtaClient;
use App\Support\NovaPoshta\NovaPoshtaException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The Nova Poshta comboboxes of checkout: cities and pickup points from
 * the local directory, streets and the delivery estimate from the API.
 */
class NovaPoshtaController extends Controller
{
    public const int CITIES = 10;

    public const int WAREHOUSES = 30;

    public const int STREETS = 20;

    /**
     * Cities by name in either language; the biggest ones before typing.
     */
    public function cities(Request $request): JsonResponse
    {
        $locale = Locale::current();

        $cities = NpCity::query()
            ->active()
            ->matching($this->text($request))
            ->limit(self::CITIES)
            ->get()
            ->map(fn (NpCity $city): array => [
                'ref' => $city->ref,
                'name' => $city->name($locale),
                'area' => $city->area($locale),
            ]);

        return response()->json(['cities' => $cities]);
    }

    /**
     * Branches or parcel lockers of a city that take the cart's parcel.
     */
    public function warehouses(Request $request, CurrentCart $currentCart, CartPricing $pricing): JsonResponse
    {
        $locale = Locale::current();
        $type = DeliveryMethod::tryFrom((string) $request->query('method'))?->warehouseType();

        if ($type === null) {
            return response()->json(['warehouses' => []]);
        }

        $weight = $pricing->price($currentCart->find(), $locale)->shippingWeightGrams();

        $warehouses = NpWarehouse::query()
            ->active()
            ->where('city_ref', (string) $request->query('city'))
            ->where('type', $type)
            ->taking($weight)
            ->matching($this->text($request))
            ->orderByRaw('cast(number as integer)')
            ->limit(self::WAREHOUSES)
            ->get()
            ->map(fn (NpWarehouse $warehouse): array => [
                'ref' => $warehouse->ref,
                'name' => $warehouse->name($locale),
            ]);

        return response()->json(['warehouses' => $warehouses]);
    }

    /**
     * Streets of a city for the courier, from the API (they aren't copied
     * locally: Kyiv alone has thousands). Names are Ukrainian only.
     */
    public function streets(Request $request, NovaPoshtaClient $client): JsonResponse
    {
        $city = (string) $request->query('city');
        $text = DirectorySearch::normalize($this->text($request));

        if ($text === '' || ! NpCity::query()->active()->whereKey($city)->exists()) {
            return response()->json(['streets' => []]);
        }

        try {
            $streets = Cache::remember("np:streets:{$city}:{$text}", now()->addDay(), fn (): array => array_map(
                fn (array $street): array => [
                    'ref' => (string) ($street['Ref'] ?? ''),
                    'name' => trim(($street['StreetsType'] ?? '').' '.($street['Description'] ?? '')),
                ],
                $client->call('Address', 'getStreet', [
                    'CityRef' => $city,
                    'FindByString' => $text,
                    'Limit' => (string) self::STREETS,
                ]),
            ));
        } catch (NovaPoshtaException) {
            // The buyer can still type the street; the manager checks it.
            return response()->json(['streets' => [], 'unavailable' => true]);
        }

        return response()->json(['streets' => $streets]);
    }

    /**
     * Roughly what delivery of the cart's parcel costs and when it arrives.
     */
    public function estimate(Request $request, CurrentCart $currentCart, CartPricing $pricing, DeliveryEstimate $estimates): JsonResponse
    {
        $locale = Locale::current();
        $method = DeliveryMethod::tryFrom((string) $request->query('method'));
        $city = (string) $request->query('city');

        if ($method === null || ! NpCity::query()->active()->whereKey($city)->exists()) {
            return response()->json(['cost' => null, 'date' => null]);
        }

        $cart = $pricing->price($currentCart->find(), $locale);
        $estimate = $estimates->for($city, $method, $cart->shippingWeightGrams(), $cart->total());
        $date = $estimate === null ? null : $estimate['date'];

        return response()->json([
            'cost' => $estimate === null ? null : $estimate['cost'],
            // "8 грудня" / "8 декабря", rendered here: the same text on the server and in the browser.
            'date' => $date?->settings(['locale' => $locale->value])->isoFormat('D MMMM'),
        ]);
    }

    protected function text(Request $request): string
    {
        $text = $request->query('q');

        return is_string($text) ? mb_substr(trim($text), 0, 100) : '';
    }
}
