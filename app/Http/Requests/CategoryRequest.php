<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The routes check permissions, and the controller checks who owns the category.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $slug = $this->input('slug');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            // Works when the page's script does not run, and tidies anything typed by hand.
            'slug' => Str::slug(is_string($slug) && trim($slug) !== '' ? $slug : (is_string($name) ? $name : '')),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($id)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:2000'],
            // SVG is left out on purpose: it can carry scripts.
            'icon' => ['nullable', 'image', 'mimes:webp,jpeg,png,jpg,gif', 'max:2048'],
            'icon_class' => ['nullable', 'string', 'max:80', Rule::in(array_keys(\App\Support\CategoryIcons::all()))],
            'is_active' => ['nullable', 'boolean'],
            'remove_icon' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Enter a name for this category.',
            'name.unique' => 'There is already a category with this name.',
            'slug.required' => 'Enter a web address using letters or numbers.',
            'slug.unique' => 'Another category already uses this web address.',
            'icon.image' => 'Choose a JPG, PNG, WebP or GIF image.',
            'icon.mimes' => 'Choose a JPG, PNG, WebP or GIF image.',
            'icon.max' => 'This image is too large. The limit is 2 MB.',
        ];
    }
}
