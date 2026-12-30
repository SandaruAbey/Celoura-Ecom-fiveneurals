<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The routes check permissions, and the controller checks who owns the product.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $variants = collect(is_array($this->input('variants')) ? $this->input('variants') : [])
            ->filter(fn ($row, $key) => is_array($row) && preg_match('/^\d+(-\d+)*$/', (string) $key))
            ->map(fn ($row) => [
                'price' => $this->blank($row['price'] ?? null),
                'purchase_price' => $this->blank($row['purchase_price'] ?? null),
                'discount_price' => $this->blank($row['discount_price'] ?? null),
                'stock' => $this->blank($row['stock'] ?? null),
                'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'purchase_price' => $this->blankToNull('purchase_price'),
            'discount_price' => $this->blankToNull('discount_price'),
            'deal_ends_at' => $this->blankToNull('deal_ends_at'),
            'variants' => $variants->all(),
        ]);
    }

    /**
     * Sold in combinations (such as size and grade), each with its own price and stock.
     */
    public function usesVariants(): bool
    {
        return ! empty($this->input('variants'));
    }

    public function rules(): array
    {
        // SVG is left out on purpose: it can carry scripts.
        $image = ['image', 'mimes:webp,jpeg,png,jpg,gif', 'max:6144'];

        // With combinations, each one has its own price and stock, so the product's own are not asked for.
        $simple = ! $this->usesVariants();

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => $simple ? ['required', 'numeric', 'min:0.01', 'max:99999999.99'] : ['nullable'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'discount_price' => $simple ? ['nullable', 'numeric', 'min:0.01', 'lt:price', 'required_with:deal_ends_at'] : ['nullable'],
            'deal_ends_at' => ['nullable', 'date', $this->dealDateRule()],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'available_qty' => $simple ? ['required', 'integer', 'min:0', 'max:1000000'] : ['nullable'],
            'variants' => ['nullable', 'array', 'max:200'],
            'variants.*.price' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'variants.*.purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'variants.*.discount_price' => ['nullable', 'numeric', 'min:0.01', 'lt:variants.*.price'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['boolean'],
            'default_variant' => ['nullable', 'string', 'max:191'],
            'variant_images' => ['nullable', 'array'],
            'variant_images.*' => ['nullable', ...$image],
            'remove_variant_images' => ['nullable', 'array'],
            'remove_variant_images.*' => ['nullable', 'boolean'],
            'image' => ['nullable', ...$image],
            'sub_images' => ['nullable', 'array', 'max:10'],
            'sub_images.*' => $image,
            'remove_image' => ['nullable', 'boolean'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'is_active' => ['nullable', 'boolean'],
            'is_sell_as_a_single_item' => ['nullable', 'boolean'],
            'related_products' => ['nullable', 'array'],
            'related_products.*' => ['integer', 'exists:products,id'],
        ];
    }

    /**
     * Each combination must use this category's options, one from each option group,
     * and every combination must use the same groups.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $this->usesVariants() || $validator->errors()->has('category_id')) {
                return;
            }

            // Option id => its group (Size, Grade). Built with a loop, as flatMap would renumber the ids.
            $optionGroups = [];
            foreach (Category::with('variations.options')->find($this->input('category_id'))?->variations ?? [] as $variation) {
                foreach ($variation->options as $option) {
                    $optionGroups[$option->id] = $variation->id;
                }
            }
            $groupSets = [];

            foreach (array_keys($this->input('variants')) as $key) {
                $ids = array_map('intval', explode('-', (string) $key));
                $groups = array_map(fn ($id) => $optionGroups[$id] ?? null, $ids);

                if (in_array(null, $groups, true) || count($groups) !== count(array_unique($groups)) || ProductVariant::keyFor($ids) !== (string) $key) {
                    $validator->errors()->add('variants', 'Some options do not belong to this category. Tick the options again.');

                    return;
                }

                sort($groups);
                $groupSets[implode('-', $groups)] = true;
            }

            if (count($groupSets) > 1) {
                $validator->errors()->add('variants', 'Every row must use the same option groups.');
            }

            $active = collect($this->input('variants'))->where('is_active', true);
            if ($active->isEmpty()) {
                $validator->errors()->add('variants', 'Switch on at least one option, or customers cannot buy this product.');
            }

            if ($this->input('deal_ends_at') && $active->whereNotNull('discount_price')->isEmpty()) {
                $validator->errors()->add('deal_ends_at', 'A deal needs a sale price on at least one option.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'variants.*.price.required' => 'Enter a price for every option.',
            'variants.*.price.numeric' => 'Enter each price as a number.',
            'variants.*.price.min' => 'Each price must be more than 0.',
            'variants.*.discount_price.numeric' => 'Enter each sale price as a number.',
            'variants.*.discount_price.min' => 'A sale price must be more than 0. Leave it empty for no sale.',
            'variants.*.discount_price.lt' => 'A sale price must be lower than its price.',
            'variants.*.stock.required' => 'Enter the stock for every option. Use 0 if none.',
            'variants.*.stock.integer' => 'Enter stock as a whole number.',
            'variants.*.stock.min' => 'Stock cannot be below 0.',
            'variants.max' => 'A product can have up to 200 combinations.',
            'variant_images.*.image' => 'Each variation image must be a valid image file.',
            'variant_images.*.mimes' => 'Variation images must be JPG, PNG, WebP, or GIF.',
            'variant_images.*.max' => 'Each variation image must be 6 MB or smaller.',
            'name.required' => 'Enter a name for this product.',
            'price.required' => 'Enter a price.',
            'price.numeric' => 'Enter the price as a number.',
            'price.min' => 'The price must be more than 0.',
            'discount_price.numeric' => 'Enter the sale price as a number.',
            'discount_price.min' => 'The sale price must be more than 0. Leave it empty for no sale.',
            'discount_price.lt' => 'The sale price must be lower than the price.',
            'discount_price.required_with' => 'A deal needs a sale price.',
            'deal_ends_at.date' => 'Enter a valid date and time.',
            'category_id.required' => 'Choose a category.',
            'category_id.exists' => 'Choose a category from the list.',
            'available_qty.required' => 'Enter how many you have in stock. Use 0 if none.',
            'available_qty.integer' => 'Enter a whole number.',
            'available_qty.min' => 'Stock cannot be below 0.',
            'image.image' => 'Choose a JPG, PNG, WebP or GIF image.',
            'image.mimes' => 'Choose a JPG, PNG, WebP or GIF image.',
            'image.max' => 'This image is too large. The limit is 6 MB.',
            'sub_images.max' => 'Add up to 10 photos at a time.',
            'sub_images.*.image' => 'Each photo must be a JPG, PNG, WebP or GIF image.',
            'sub_images.*.mimes' => 'Each photo must be a JPG, PNG, WebP or GIF image.',
            'sub_images.*.max' => 'One of these photos is too large. The limit is 6 MB each.',
        ];
    }

    private function blankToNull(string $key): mixed
    {
        return $this->blank($this->input($key));
    }

    private function blank(mixed $value): mixed
    {
        return is_string($value) && trim($value) === '' ? null : $value;
    }

    /**
     * A new end date must be in the future. A deal that already ended can stay as it is,
     * so an old deal does not stop someone saving another change.
     */
    private function dealDateRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            try {
                $date = Carbon::parse($value);
            } catch (\Throwable) {
                return;
            }

            $id = $this->route('id');
            $saved = $id ? Product::find($id)?->deal_ends_at?->format('Y-m-d H:i') : null;

            if ($date->isPast() && $date->format('Y-m-d H:i') !== $saved) {
                $fail('Choose a date and time in the future.');
            }
        };
    }
}
