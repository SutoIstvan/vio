<?php

namespace App\Http\Requests\Storefront;

use App\Enums\Locale;
use App\Models\Product;
use App\Support\Chat\PersonalData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:'.config('chat.limits.message_length')],
            // The product page the question is asked on.
            'product_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * The question without phones, emails and card numbers.
     */
    public function message(): string
    {
        return PersonalData::mask($this->string('message')->trim()->toString());
    }

    public function viewedProduct(): ?Product
    {
        return $this->filled('product_id')
            ? Product::query()->visibleIn(Locale::current())->find($this->integer('product_id'))
            : null;
    }
}
