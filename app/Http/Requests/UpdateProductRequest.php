<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'sku')
                    ->ignore($this->route('id')), 
            ],

            'name' => ['sometimes', 'required', 'string', 'max:255'],

            'description' => ['nullable', 'string'],

            'price' => ['sometimes', 'required', 'numeric', 'min:0'],

            'stock_quantity' => ['sometimes', 'required', 'integer', 'min:0'],

            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],

            'status' => ['sometimes', 'in:active,inactive,discontinued'],
        ];
    }
}