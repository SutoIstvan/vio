<?php

namespace App\Http\Requests\Storefront;

use App\Enums\DeliveryMethod;
use App\Enums\PaymentMethod;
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
        $pickupPoint = array_map(
            fn (DeliveryMethod $method): string => $method->value,
            array_filter(DeliveryMethod::cases(), fn (DeliveryMethod $method): bool => $method->toPickupPoint()),
        );

        return [
            'phone' => ['required', 'string', 'regex:/^\+380\d{9}$/'],
            'first_name' => ['required', 'string', 'max:50', 'regex:'.self::CYRILLIC_NAME],
            'last_name' => ['required', 'string', 'max:50', 'regex:'.self::CYRILLIC_NAME],
            'middle_name' => ['nullable', 'string', 'max:50', 'regex:'.self::CYRILLIC_NAME],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'delivery_method' => ['required', Rule::enum(DeliveryMethod::class)],
            'city' => ['required', 'string', 'max:120'],
            'warehouse' => ['nullable', Rule::requiredIf(in_array($this->input('delivery_method'), $pickupPoint, true)), 'string', 'max:255'],
            'street' => ['nullable', Rule::requiredIf($this->input('delivery_method') === DeliveryMethod::Courier->value), 'string', 'max:255'],
            'house' => ['nullable', Rule::requiredIf($this->input('delivery_method') === DeliveryMethod::Courier->value), 'string', 'max:20'],
            'flat' => ['nullable', 'string', 'max:20'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::available())],
            'comment' => ['nullable', 'string', 'max:1000'],
            'do_not_call' => ['boolean'],
            // The total shown on the button: the order is refused if it changed.
            'total' => ['required', 'integer', 'min:0'],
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (['phone', 'first_name', 'last_name', 'middle_name', 'email', 'city', 'warehouse', 'street', 'house', 'flat', 'comment'] as $field) {
            $label = __("storefront.checkout.fields.{$field}");
            $attributes[$field] = is_string($label) ? mb_strtolower($label) : $field;
        }

        return $attributes;
    }

    public function details(): CheckoutDetails
    {
        $text = fn (string $key): ?string => $this->filled($key) ? trim($this->string($key)->value()) : null;

        return new CheckoutDetails(
            phone: $this->string('phone')->value(),
            firstName: trim($this->string('first_name')->value()),
            lastName: trim($this->string('last_name')->value()),
            middleName: $text('middle_name'),
            email: $text('email'),
            deliveryMethod: $this->enum('delivery_method', DeliveryMethod::class) ?? DeliveryMethod::Warehouse,
            city: trim($this->string('city')->value()),
            warehouse: $text('warehouse'),
            street: $text('street'),
            house: $text('house'),
            flat: $text('flat'),
            paymentMethod: $this->enum('payment_method', PaymentMethod::class) ?? PaymentMethod::Card,
            comment: $text('comment'),
            doNotCall: $this->boolean('do_not_call'),
            expectedTotal: $this->integer('total'),
        );
    }

    protected function message(string $key): string
    {
        $message = __("storefront.checkout.errors.{$key}");

        return is_string($message) ? $message : $key;
    }
}
