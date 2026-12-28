<?php

namespace App\Http\Requests;

use App\Models\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CurrencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The routes check permissions.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        $rate = $this->input('base_per_unit');

        $this->merge([
            'code' => is_string($code) ? strtoupper(trim($code)) : $code,
            'symbol' => is_string($this->input('symbol')) ? trim($this->input('symbol')) : $this->input('symbol'),
            // People paste rates with thousands commas, such as 1,234.50.
            'base_per_unit' => is_string($rate) ? str_replace([',', ' '], '', $rate) : $rate,
        ]);
    }

    public function rules(): array
    {
        $editing = $this->route('id') !== null;

        return [
            // The code cannot change once added, as orders refer to it.
            'code' => $editing ? ['prohibited'] : ['required', 'string', 'size:3', Rule::in(array_keys(config('shop.currency_names'))), Rule::unique('currencies', 'code')],
            'symbol' => ['required', 'string', 'max:8'],
            'base_per_unit' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'rounding' => ['required', Rule::in(array_keys(Currency::ROUNDING))],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Choose a currency.',
            'code.in' => 'Choose a currency from the list.',
            'code.unique' => 'This currency is already added.',
            'symbol.required' => 'Enter the symbol customers see, such as $.',
            'base_per_unit.required' => 'Enter the exchange rate.',
            'base_per_unit.numeric' => 'Enter the rate as a number, such as 300.50.',
            'base_per_unit.gt' => 'The rate must be more than 0.',
        ];
    }
}
