<?php

namespace App\Http\Requests;

use App\Models\VariationOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VariationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The routes check permissions.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        // Options arrive in the order shown. Empty new rows are left out, so an extra blank row does no harm.
        $options = collect(is_array($this->input('options')) ? $this->input('options') : [])
            ->filter(fn ($option) => is_array($option))
            ->map(function ($option) {
                $rawColor = is_string($option['color_code'] ?? null) ? strtoupper(trim($option['color_code'])) : '';

                return [
                    'id' => filled($option['id'] ?? null) ? $option['id'] : null,
                    'name' => is_string($option['name'] ?? null) ? trim($option['name']) : ($option['name'] ?? null),
                    'color_code' => $rawColor !== '' ? $rawColor : null,
                ];
            })
            ->reject(fn ($option) => $option['id'] === null && ($option['name'] === null || $option['name'] === ''))
            ->values()
            ->all();

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'options' => $options,
            'categories' => is_array($this->input('categories')) ? array_values($this->input('categories')) : [],
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('variations', 'name')->ignore($this->route('id'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'categories' => ['array'],
            'categories.*' => ['integer', 'distinct', 'exists:categories,id'],
            'options' => ['required', 'array', 'max:50'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'options.*.color_code' => ['nullable', 'string', 'regex:/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/'],
        ];
    }

    /**
     * An existing option can only be kept or renamed by this group, never taken from another one.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $ids = collect($this->input('options'))->pluck('id')->filter()->map(fn ($id) => (int) $id);
            if ($ids->isEmpty()) {
                return;
            }

            $own = $this->route('id')
                ? VariationOption::where('variation_id', $this->route('id'))->whereIn('id', $ids)->pluck('id')
                : collect();

            if ($ids->diff($own)->isNotEmpty() || $ids->duplicates()->isNotEmpty()) {
                $validator->errors()->add('options', 'The options changed while you were editing. Reload the page and try again.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Enter a name, such as Size or Grade.',
            'name.unique' => 'There is already a variation with this name.',
            'options.required' => 'Add at least one option, such as 100g.',
            'options.max' => 'A variation can have up to 50 options.',
            'options.*.name.required' => 'Enter a name for this option, or remove it.',
            'options.*.name.max' => 'Keep option names to 60 characters.',
            'options.*.name.distinct' => 'This option is listed twice.',
            'options.*.color_code.regex' => 'Pick a valid hex color (for example #F82BA9).',
        ];
    }
}
