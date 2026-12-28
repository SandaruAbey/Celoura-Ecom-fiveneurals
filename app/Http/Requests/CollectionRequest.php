<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The routes check permissions, and the controller checks who owns the collection.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            // In the order shown on the form.
            'products' => is_array($this->input('products')) ? array_values($this->input('products')) : [],
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('product_lists', 'name')->ignore($this->route('id'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'products' => ['array', 'max:60'],
            'products.*' => ['integer', 'distinct', 'exists:products,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Enter a name, such as Gift Ideas.',
            'name.unique' => 'There is already a collection with this name.',
            'products.max' => 'A collection can hold up to 60 products.',
            'products.*.exists' => 'One of these products was deleted. Reload the page and try again.',
            'products.*.distinct' => 'A product is listed twice.',
        ];
    }
}
