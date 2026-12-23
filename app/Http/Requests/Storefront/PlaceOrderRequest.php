<?php

namespace App\Http\Requests\Storefront;

use App\Enums\DeliveryMethod;
use App\Enums\Locale;
use App\Enums\PaymentMethod;
use App\Models\NpCity;
use App\Models\NpWarehouse;
use App\Support\Orders\CheckoutDetails;
use App\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    /**
     * Names as Nova Poshta takes them for the recipient: Cyrillic letters
     * (Ukrainian and Russian), apostrophe, hyphen, spaces.
     */
    public const string CYRILLIC_NAME = "/^[А-ЯЁЄІЇҐа-яёєіїґ'’ʼ\\- ]+$/u";

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone) && ($normalized = Phone::normalize($phone)) !== null) {
            $this->merge(['phone' => $normalized]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $method = DeliveryMethod::tryFrom((string) $this->input('delivery_method'));
        $isCourier = $method === DeliveryMethod::Courier;

        return [
            'phone' => ['required', 'string', 'regex:/^\+380\d{9}$/'],
            'first_name' => ['required', 'string', 'max:50', 'regex:'.self::CYRILLIC_NAME],
            'last_name' => ['required', 'string', 'max:50', 'regex:'.self::CYRILLIC_NAME],
            'middle_name' => ['nullable', 'string', 'max:50', 'regex:'.self::CYRILLIC_NAME],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'delivery_method' => ['required', Rule::enum(DeliveryMethod::class)],
            // Chosen from the local Nova Poshta directory (NovaPoshtaController).
            'city_ref' => ['required', 'string', Rule::exists(NpCity::class, 'ref')->where('is_active', true)],
            'warehouse_ref' => [
                // A branch picked before switching to the courier doesn't matter.
                Rule::excludeIf($isCourier),
                'nullable',
                Rule::requiredIf($method?->toPickupPoint() ?? false),
                'string',
                Rule::exists(NpWarehouse::class, 'ref')
                    ->where('is_active', true)
                    ->where('city_ref', (string) $this->input('city_ref'))
                    ->where('type', $method?->warehouseType()->value ?? ''),
            ],
            // Picked from Nova Poshta's suggestions; typed by hand when the API is down.
            'street_ref' => ['nullable', 'uuid'],
            'street' => ['nullable', Rule::requiredIf($isCourier), 'string', 'max:255'],
            'house' => ['nullable', Rule::requiredIf($isCourier), 'string', 'max:20'],
            'flat' => ['nullable', 'string', 'max:20'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::available())],
            'comment' => ['nullable', 'string', 'max:1000'],
            'do_not_call' => ['boolean'],
            // The total shown on the button: the order is refused if it changed.
            'total' => ['required', 'integer', 'min:0'],
            // Packs on order the buyer saw: refused if more or fewer are on order now.
            'quantity_on_order' => ['nullable', 'integer', 'min:0'],
            // Goods in stock at once, goods on order later (a second order).
            'ship_in_parts' => ['boolean'],
            // Repeated submits of one form place one order (CheckoutController).
            'idempotency_key' => ['required', 'uuid'],
            // Honeypot: hidden from people, filled in by bots.
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $cyrillic = $this->message('cyrillic');

        return [
            'phone.regex' => $this->message('phone'),
            'first_name.regex' => $cyrillic,
            'last_name.regex' => $cyrillic,
            'middle_name.regex' => $cyrillic,
            'city_ref.required' => $this->message('choose_city'),
            'city_ref.exists' => $this->message('choose_city'),
            'warehouse_ref.required' => $this->message('choose_warehouse'),
            'warehouse_ref.exists' => $this->message('choose_warehouse'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        $fields = ['phone', 'first_name', 'last_name', 'middle_name', 'email', 'street', 'house', 'flat', 'comment'];
        $labels = ['city_ref' => 'city', 'warehouse_ref' => 'warehouse', ...array_combine($fields, $fields)];

        foreach ($labels as $field => $key) {
            $label = __("storefront.checkout.fields.{$key}");
            $attributes[$field] = is_string($label) ? mb_strtolower($label) : $field;
        }

        return $attributes;
    }

    /**
     * Valid details, with the place names read from the directory in the
     * language of the page, as the buyer saw them.
     */
    public function details(Locale $locale): CheckoutDetails
    {
        $text = fn (string $key): ?string => $this->filled($key) ? trim($this->string($key)->value()) : null;
        $deliveryMethod = $this->enum('delivery_method', DeliveryMethod::class) ?? DeliveryMethod::Warehouse;
        $city = NpCity::query()->findOrFail($this->string('city_ref')->value());
        $warehouse = $deliveryMethod->toPickupPoint()
            ? NpWarehouse::query()->findOrFail($this->string('warehouse_ref')->value())
            : null;
        $isCourier = $deliveryMethod === DeliveryMethod::Courier;

        return new CheckoutDetails(
            phone: $this->string('phone')->value(),
            firstName: trim($this->string('first_name')->value()),
            lastName: trim($this->string('last_name')->value()),
            middleName: $text('middle_name'),
            email: $text('email'),
            deliveryMethod: $deliveryMethod,
            cityRef: $city->ref,
            city: $city->name($locale),
            warehouseRef: $warehouse?->ref,
            warehouse: $warehouse?->name($locale),
            streetRef: $isCourier ? $text('street_ref') : null,
            street: $isCourier ? $text('street') : null,
            house: $isCourier ? $text('house') : null,
            flat: $isCourier ? $text('flat') : null,
            paymentMethod: $this->enum('payment_method', PaymentMethod::class) ?? PaymentMethod::Card,
            comment: $text('comment'),
            doNotCall: $this->boolean('do_not_call'),
            expectedTotal: $this->integer('total'),
            expectedQuantityOnOrder: $this->integer('quantity_on_order'),
            shipInParts: $this->boolean('ship_in_parts'),
        );
    }

    protected function message(string $key): string
    {
        $message = __("storefront.checkout.errors.{$key}");

        return is_string($message) ? $message : $key;
    }
}
