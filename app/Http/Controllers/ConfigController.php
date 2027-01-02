<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Banner;
use App\Models\Configuration;
use App\Models\Currency;
use App\Models\DeliveryOption;
use App\Models\DeliveryZone;
use App\Models\PaymentOption;
use App\Models\PickupStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Store settings, one section at a time. Each section is its own form and saves only its own fields.
 * Amounts (delivery fees, the order minimum) are in the base currency and converted for customers.
 */
class ConfigController extends Controller
{
    public const SECTIONS = [
        'contact' => ['Store contact', 'bx-store', 'Email, phone and help link customers see'],
        'social' => ['Social links', 'bx-share-alt', 'Shown in the store footer'],
        'payments' => ['Payments', 'bx-credit-card', 'Which ways to pay are offered'],
        'delivery' => ['Delivery', 'bx-package', 'Delivery choices and their fees'],
        'orders' => ['Order', 'bx-cart', 'Order options, minimum spent and numbering'],
        'homepage' => ['Home page', 'bx-home', 'Main banner text, photo and slides'],
        'whatsapp' => ['WhatsApp', 'bx-message-rounded-dots', 'Chat button on the store'],
    ];

    private const SOCIAL = [
        'facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'tiktok_url' => 'TikTok',
        'youtube_url' => 'YouTube', 'linkedin_url' => 'LinkedIn', 'twitter_url' => 'X (Twitter)',
    ];

    public function index(Request $request)
    {
        $section = array_key_exists($request->query('section'), self::SECTIONS) ? $request->query('section') : 'contact';

        return view('configurations.index', [
            'section' => $section,
            'sections' => self::SECTIONS,
            'social' => self::SOCIAL,
            'config' => $this->config(),
            'base' => Currency::base(),
            'currencies' => Currency::offered(),
            'paymentOptions' => PaymentOption::orderBy('id')->get(),
            'pickupStores' => PickupStore::orderBy('id')->get(),
            'deliveryZones' => DeliveryZone::with('options')->orderBy('position')->orderBy('id')->paginate(15, ['*'], 'zones_page')->withQueryString(),
            'banners' => Banner::latest('id')->paginate(15, ['*'], 'banners_page')->withQueryString(),
        ]);
    }

    public function updateContact(Request $request)
    {
        $data = $request->validate([
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s-]+$/'],
            'support_help_center' => ['nullable', 'url:http,https', 'max:255'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
        ], [
            'support_phone.regex' => 'Use numbers, spaces and + only, such as +94 77 123 4567.',
            'support_help_center.url' => 'Enter a full web address, starting with https://.',
            'website_url.url' => 'Enter a full website address, starting with https://.',
        ]);

        return $this->save($data, 'contact', 'Store contact details were saved.');
    }

    public function updateSocial(Request $request)
    {
        $rules = collect(self::SOCIAL)->mapWithKeys(fn ($label, $field) => [$field => ['nullable', 'url:http,https', 'max:255']])->all();
        $messages = collect(self::SOCIAL)->mapWithKeys(fn ($label, $field) => ["{$field}.url" => "Enter the full {$label} address, starting with https://."])->all();

        return $this->save($request->validate($rules, $messages), 'social', 'Social links were saved.');
    }

    public function updatePayments(Request $request)
    {
        $options = PaymentOption::orderBy('id')->get();
        $data = $request->validate([
            'payments' => ['array'],
            'payments.*.name' => ['required', 'string', 'max:60'],
            'payments.*.is_active' => ['nullable', 'boolean'],
            'direct_payment_instructions' => ['nullable', 'string', 'max:2000'],
        ], ['payments.*.name.required' => 'Enter the name customers see for each way to pay.']);

        $active = $options->filter(fn ($option) => (bool) ($data['payments'][$option->id]['is_active'] ?? false));
        if ($active->isEmpty()) {
            return back()->withInput()->withErrors(['payments' => 'Leave at least one way to pay switched on, or customers cannot check out.']);
        }

        DB::transaction(function () use ($options, $data) {
            foreach ($options as $option) {
                $option->update([
                    'name' => trim($data['payments'][$option->id]['name'] ?? $option->name),
                    'is_active' => (bool) ($data['payments'][$option->id]['is_active'] ?? false),
                ]);
            }
            if (array_key_exists('direct_payment_instructions', $data)) {
                $this->config()->update([
                    'direct_payment_instructions' => trim((string) ($data['direct_payment_instructions'] ?? '')) ?: null,
                ]);
            }
            $this->log('Payment options updated.');
        });

        return $this->back('payments', 'Payment options were saved.');
    }

    public function storeZone(Request $request)
    {
        $data = $this->validateZone($request);
        $zone = DeliveryZone::create($data + ['position' => (int) DeliveryZone::max('position') + 1, 'is_rest_of_world' => false]);
        $this->log("Delivery zone '{$zone->name}' added.", 'created', 'DeliveryZone', $zone->id);

        return $this->back('delivery', "{$zone->name} was added. Now add its delivery options.");
    }

    public function updateZone(Request $request, $id)
    {
        $zone = DeliveryZone::findOrFail($id);
        $data = $this->validateZone($request, $zone);
        $zone->update($data);
        $this->log("Delivery zone '{$zone->name}' updated.", 'updated', 'DeliveryZone', $zone->id);

        return $this->back('delivery', "{$zone->name} was saved.");
    }

    public function deleteZone($id)
    {
        $zone = DeliveryZone::findOrFail($id);
        // Without it, countries outside the other zones could not be delivered to at all.
        abort_if($zone->is_rest_of_world, 404);

        $this->log("Delivery zone '{$zone->name}' deleted.", 'deleted', 'DeliveryZone', $zone->id);
        $zone->delete();

        return $this->back('delivery', "{$zone->name} was deleted. Its countries now use \"Rest of the world\".");
    }

    public function storeDeliveryFee(Request $request)
    {
        $zone = DeliveryZone::findOrFail($request->input('delivery_zone_id'));
        $data = $request->validateWithBag("newOption{$zone->id}", $this->deliveryRules($zone->id), $this->deliveryMessages());
        $option = $zone->options()->create([
            'name' => trim($data['name']), 'price' => $data['price'], 'free_over' => $this->amountOrNull($data['free_over'] ?? null), 'is_active' => true,
        ]);
        $this->log("Delivery option '{$option->name}' added to {$zone->name}.", 'created', 'DeliveryOption', $option->id);

        return $this->back('delivery', "{$option->name} was added to {$zone->name}.");
    }

    public function updateDeliveryFee(Request $request, $id)
    {
        $option = DeliveryOption::findOrFail($id);
        $data = $request->validateWithBag("delivery{$option->id}", $this->deliveryRules($option->delivery_zone_id, $option->id) + ['is_active' => ['nullable', 'boolean']], $this->deliveryMessages());

        $option->update([
            'name' => trim($data['name']), 'price' => $data['price'], 'free_over' => $this->amountOrNull($data['free_over'] ?? null), 'is_active' => $request->boolean('is_active'),
        ]);
        $this->log("Delivery option '{$option->name}' updated.", 'updated', 'DeliveryOption', $option->id);

        return $this->back('delivery', "{$option->name} was saved.");
    }

    public function deleteDeliveryFee($id)
    {
        $option = DeliveryOption::findOrFail($id);
        // Orders keep the option's name and fee, so removing one never changes past orders.
        $this->log("Delivery option '{$option->name}' deleted.", 'deleted', 'DeliveryOption', $option->id);
        $option->delete();

        return $this->back('delivery', "{$option->name} was deleted. Past orders keep their delivery details.");
    }

    /**
     * A zone needs a name and, unless it covers everywhere else, its countries. A country belongs to one zone only.
     */
    private function validateZone(Request $request, ?DeliveryZone $zone = null): array
    {
        $bag = $zone ? "zone{$zone->id}" : 'newZone';
        $data = $request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:60', Rule::unique('delivery_zones', 'name')->ignore($zone?->id)],
            'countries' => $zone?->is_rest_of_world ? ['prohibited'] : ['required', 'array', 'min:1'],
            'countries.*' => ['string', 'distinct', Rule::in(array_keys(config('shop.countries')))],
        ], [
            'name.required' => 'Enter a name, such as Australia.',
            'name.unique' => 'There is already a zone with this name.',
            'countries.required' => 'Choose at least one country.',
            'countries.min' => 'Choose at least one country.',
        ]);

        if (! $zone?->is_rest_of_world) {
            $taken = DeliveryZone::when($zone, fn ($query) => $query->whereKeyNot($zone->id))->get()
                ->flatMap(fn (DeliveryZone $other) => collect($other->countries)->mapWithKeys(fn ($code) => [$code => $other->name]));
            $clash = collect($data['countries'])->filter(fn ($code) => $taken->has($code));
            if ($clash->isNotEmpty()) {
                $names = config('shop.countries');
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'countries' => $clash->map(fn ($code) => ($names[$code] ?? $code).' is already in '.$taken[$code])->join('. ').'. Take it out of that zone first.',
                ])->errorBag($bag);
            }
        }

        return ['name' => trim($data['name'])] + ($zone?->is_rest_of_world ? [] : ['countries' => array_values($data['countries'])]);
    }

    private function amountOrNull($value): ?float
    {
        return $value === null || $value === '' || (float) $value <= 0 ? null : (float) $value;
    }

    public function updateThreshold(Request $request)
    {
        $data = $request->validate([
            'minimum_spent' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'order_number_mode' => ['nullable', 'string', Rule::in(['random', 'sequential'])],
            'order_number_prefix' => ['nullable', 'string', 'max:16', 'regex:/^[A-Za-z0-9_-]*$/'],
            'order_number_next' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'order_number_padding' => ['nullable', 'integer', 'min:1', 'max:10'],
            'order_number_pattern' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9{}\/_-]*$/'],
            'enable_gift_order' => ['nullable', 'boolean'],
            'enable_self_order' => ['nullable', 'boolean'],
            'enable_store_pickup' => ['nullable', 'boolean'],
        ], [
            'minimum_spent.numeric' => 'Enter the amount as a number, or leave it empty for no minimum.',
            'order_number_prefix.regex' => 'Prefix may only contain letters, numbers, hyphens, or underscores.',
            'order_number_next.integer' => 'Enter a whole number starting from 1.',
            'order_number_next.min' => 'Next sequence number must be at least 1.',
            'order_number_pattern.regex' => 'Format pattern may only use letters, numbers, tokens like {PREFIX}, {YYYY}, {MM}, {DD}, {SEQ}, and separators (-, /, _).',
        ]);

        $config = $this->config();
        // Empty or 0 means no minimum.
        $minimum = (float) ($data['minimum_spent'] ?? 0);
        $mode = $data['order_number_mode'] ?? ($config->order_number_mode ?: 'random');
        $prefix = array_key_exists('order_number_prefix', $data)
            ? strtoupper(trim((string) $data['order_number_prefix']))
            : ($config->order_number_prefix ?? 'ORD');
        $next = (int) ($data['order_number_next'] ?? ($config->order_number_next ?: 1));
        $padding = (int) ($data['order_number_padding'] ?? ($config->order_number_padding ?: 5));
        $pattern = array_key_exists('order_number_pattern', $data)
            ? trim((string) $data['order_number_pattern'])
            : ($config->order_number_pattern ?: '{PREFIX}-{SEQ}');
        if ($pattern === '') {
            $pattern = '{PREFIX}-{SEQ}';
        }
        if (! str_contains(strtoupper($pattern), '{SEQ}')) {
            $pattern .= '-{SEQ}';
        }

        $orderTypeFields = [];
        if ($request->hasAny(['enable_gift_order', 'enable_self_order', 'enable_store_pickup'])) {
            $enableGift = $request->boolean('enable_gift_order');
            $enableSelf = $request->boolean('enable_self_order');
            $enablePickup = $request->boolean('enable_store_pickup');

            if (! $enableGift && ! $enableSelf && ! $enablePickup) {
                return back()->withInput()->withErrors([
                    'order_types' => 'Leave at least one checkout order option switched on, or customers cannot place orders.',
                ]);
            }

            $orderTypeFields = [
                'enable_gift_order' => $enableGift,
                'enable_self_order' => $enableSelf,
                'enable_store_pickup' => $enablePickup,
            ];
        }

        return $this->save(array_merge([
            'minimum_spent' => $minimum > 0 ? $minimum : null,
            'order_number_mode' => $mode,
            'order_number_prefix' => $prefix,
            'order_number_next' => max(1, $next),
            'order_number_padding' => max(1, min(10, $padding)),
            'order_number_pattern' => strtoupper($pattern),
        ], $orderTypeFields), 'orders', 'Order settings were saved.');
    }

    public function storePickupStore(Request $request)
    {
        $data = $request->validateWithBag('pickupStore', [
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'hours' => ['nullable', 'string', 'max:120'],
            'map_url' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'name.required' => 'Enter the pickup store name.',
            'address.required' => 'Enter the store address.',
            'map_url.url' => 'Enter a valid Google Maps URL starting with https://.',
        ]);

        $store = PickupStore::create([
            'name' => trim($data['name']),
            'address' => trim($data['address']),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'hours' => trim((string) ($data['hours'] ?? '')) ?: null,
            'map_url' => trim((string) ($data['map_url'] ?? '')) ?: null,
            'is_active' => true,
        ]);

        $this->log("Pickup store '{$store->name}' added.", 'created', 'PickupStore', $store->id);

        return $this->back('orders', "Pickup store \"{$store->name}\" was added.");
    }

    public function updatePickupStore(Request $request, $id)
    {
        $store = PickupStore::findOrFail($id);

        $data = $request->validateWithBag('editPickupStore', [
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'hours' => ['nullable', 'string', 'max:120'],
            'map_url' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'name.required' => 'Enter the pickup store name.',
            'address.required' => 'Enter the store address.',
            'map_url.url' => 'Enter a valid Google Maps URL starting with https://.',
        ]);

        $store->update([
            'name' => trim($data['name']),
            'address' => trim($data['address']),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'hours' => trim((string) ($data['hours'] ?? '')) ?: null,
            'map_url' => trim((string) ($data['map_url'] ?? '')) ?: null,
        ]);

        $this->log("Pickup store '{$store->name}' updated.", 'updated', 'PickupStore', $store->id);

        return $this->back('orders', "Pickup store \"{$store->name}\" was updated.");
    }

    public function togglePickupStore($id)
    {
        $store = PickupStore::findOrFail($id);
        $store->update(['is_active' => ! $store->is_active]);
        $state = $store->is_active ? 'shown on the website' : 'hidden from the website';
        $this->log("Pickup store '{$store->name}' {$state}.", 'updated', 'PickupStore', $store->id);

        return $this->back('orders', "Pickup store \"{$store->name}\" is now {$state}.");
    }

    public function deletePickupStore($id)
    {
        $store = PickupStore::findOrFail($id);
        $name = $store->name;
        $store->delete();
        $this->log("Pickup store '{$name}' deleted.", 'deleted', 'PickupStore', (int) $id);

        return $this->back('orders', "Pickup store \"{$name}\" was removed.");
    }

    public function heroUpdate(Request $request)
    {
        $data = $request->validate([
            'hero_title' => ['required', 'string', 'max:80'],
            'hero_description' => ['required', 'string', 'max:200'],
            'hero_image_link' => ['nullable', 'string', 'max:255', 'regex:#^(https?://|/)#'],
            // A new photo is optional: the current one stays unless replaced or removed.
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096', 'dimensions:min_width=1200'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'hero_title.required' => 'Enter the main heading.',
            'hero_description.required' => 'Enter the line under the heading.',
            'hero_image_link.regex' => 'Enter a full address starting with https://, or a store page starting with /.',
            'image.image' => 'Choose a JPG, PNG or WebP photo.',
            'image.mimes' => 'Choose a JPG, PNG or WebP photo.',
            'image.max' => 'This photo is too large. The limit is 4 MB.',
            'image.dimensions' => 'Use a photo at least 1200 pixels wide, so it stays sharp on large screens.',
        ]);

        $config = $this->config();
        $old = $config->hero_image;
        $values = collect($data)->only(['hero_title', 'hero_description', 'hero_image_link'])->all();

        if ($request->hasFile('image')) {
            $values['hero_image'] = $this->storePhoto($request->file('image'), 'home');
        } elseif ($request->boolean('remove_image')) {
            $values['hero_image'] = null;
        }

        $config->update($values);
        $this->log('Home page banner updated.');

        if (array_key_exists('hero_image', $values) && $old && $old !== $values['hero_image']) {
            Storage::disk('public')->delete('home/'.$old);
        }

        return $this->back('homepage', 'The home page banner was saved.');
    }

    public function bannerUpdate(Request $request)
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096', 'dimensions:min_width=1200'],
        ], [
            'image.required' => 'Choose a photo to add.',
            'image.image' => 'Choose a JPG, PNG or WebP photo.',
            'image.mimes' => 'Choose a JPG, PNG or WebP photo.',
            'image.max' => 'This photo is too large. The limit is 4 MB.',
            'image.dimensions' => 'Use a photo at least 1200 pixels wide, so it stays sharp on large screens.',
        ]);

        $banner = Banner::create(['image' => $this->storePhoto($request->file('image'), 'banners'), 'is_active' => true]);
        $this->log('Home page slide added.', 'created', 'Banner', $banner->id);

        return $this->back('homepage', 'The slide was added.');
    }

    public function bannerRemove($id)
    {
        $banner = Banner::findOrFail($id);
        Storage::disk('public')->delete('banners/'.$banner->image);
        $this->log('Home page slide removed.', 'deleted', 'Banner', $banner->id);
        $banner->delete();

        return $this->back('homepage', 'The slide was removed.');
    }

    public function whatsappUpdate(Request $request)
    {
        // wa.me needs the number with its country code and nothing else: 94771234567.
        $request->merge(['whatsapp_number' => preg_replace('/[^0-9]/', '', (string) $request->input('whatsapp_number')) ?: null]);
        $data = $request->validate(['whatsapp_number' => ['nullable', 'digits_between:8,15']], [
            'whatsapp_number.digits_between' => 'Enter the full number with its country code, such as 94 77 123 4567.',
        ]);

        return $this->save($data, 'whatsapp', $data['whatsapp_number'] ? 'The WhatsApp number was saved.' : 'The WhatsApp button is off.');
    }

    private function deliveryRules(int $zoneId, ?int $ignore = null): array
    {
        return [
            // Names repeat across zones (Standard in Sri Lanka and abroad), but not within one.
            'name' => ['required', 'string', 'max:60', Rule::unique('delivery_options', 'name')->where('delivery_zone_id', $zoneId)->ignore($ignore)],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'free_over' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    private function deliveryMessages(): array
    {
        return [
            'name.required' => 'Enter a name, such as Standard delivery.',
            'price.required' => 'Enter the fee, or 0 for free delivery.',
            'price.numeric' => 'Enter the fee as a number.',
            'name.unique' => 'This zone already has an option with this name.',
            'free_over.numeric' => 'Enter an amount, or leave it empty.',
        ];
    }

    private function config(): Configuration
    {
        return Configuration::firstOrFail();
    }

    private function save(array $values, string $section, string $message)
    {
        $this->config()->update($values);
        $this->log(self::SECTIONS[$section][0].' updated.');

        return $this->back($section, $message);
    }

    private function back(string $section, string $message)
    {
        return redirect()->route('configurations', ['section' => $section])->with('success', $message);
    }

    /** Saved under a generated name, so a file name from someone's computer never reaches the site. */
    private function storePhoto($file, string $folder): string
    {
        $name = Str::random(32).'.'.$file->extension();
        $file->storeAs($folder, $name, 'public');

        return $name;
    }

    private function log(string $description, string $action = 'updated', string $model = 'Configuration', ?int $id = null): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => $model,
            'model_id' => $id ?? $this->config()->id,
            'description' => $description,
        ]);
    }
}
