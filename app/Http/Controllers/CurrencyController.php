<?php

namespace App\Http\Controllers;

use App\Http\Requests\CurrencyRequest;
use App\Models\ActivityLog;
use App\Models\Currency;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

/**
 * Currencies customers can shop in, under Configurations. The base currency (LKR) is where prices are entered;
 * it cannot be switched off, changed or deleted here.
 */
class CurrencyController extends Controller
{
    public function index()
    {
        $currencies = Currency::query()->orderByDesc('is_base')->orderBy('position')->orderBy('id')->paginate(20)->withQueryString();
        $orderCounts = Order::query()->selectRaw('currency, COUNT(*) as orders')->groupBy('currency')->pluck('orders', 'currency');

        return view('configurations.currencies.index', [
            'currencies' => $currencies,
            'orderCounts' => $orderCounts,
            'base' => Currency::base(),
        ]);
    }

    public function create()
    {
        return view('configurations.currencies.create', $this->formData());
    }

    public function store(CurrencyRequest $request)
    {
        $code = $request->validated('code');
        $currency = Currency::create([
            'code' => $code,
            'name' => config('shop.currency_names')[$code],
            'symbol' => $request->validated('symbol'),
            'base_per_unit' => $request->validated('base_per_unit'),
            'rounding' => $request->validated('rounding'),
            'is_active' => $request->boolean('is_active'),
            'position' => (int) Currency::max('position') + 1,
            'rate_updated_at' => now(),
        ]);

        $this->log($currency, 'created', "Currency {$currency->code} added at {$currency->rateLabel()}.");

        return redirect()->route('currencies')->with('success', "{$currency->code} was added.");
    }

    public function edit($id)
    {
        $currency = Currency::findOrFail($id);
        abort_if($currency->is_base, 404);

        return view('configurations.currencies.edit', $this->formData() + ['currency' => $currency]);
    }

    public function update(CurrencyRequest $request, $id)
    {
        $currency = Currency::findOrFail($id);
        abort_if($currency->is_base, 404);

        $oldRate = $currency->rateLabel();
        $currency->fill([
            'symbol' => $request->validated('symbol'),
            'base_per_unit' => $request->validated('base_per_unit'),
            'rounding' => $request->validated('rounding'),
            'is_active' => $request->boolean('is_active'),
        ]);
        if ($currency->isDirty('base_per_unit')) {
            $currency->rate_updated_at = now();
        }
        $currency->save();

        $this->log($currency, 'updated', "Currency {$currency->code} saved. Rate was {$oldRate}, now {$currency->rateLabel()}.");

        return redirect()->route('currencies')->with('success', "{$currency->code} was saved. New prices use it from now on; past orders keep their own rate.");
    }

    public function statusUpdate($id)
    {
        $currency = Currency::findOrFail($id);
        abort_if($currency->is_base, 404);

        $currency->update(['is_active' => ! $currency->is_active]);
        $this->log($currency, 'status updated', "Currency {$currency->code} ".($currency->is_active ? 'switched on.' : 'switched off.'));

        return back()->with('success', $currency->is_active
            ? "Customers can now shop in {$currency->code}."
            : "{$currency->code} is off. Customers who had it chosen now see ".Currency::base()->code.'.');
    }

    public function destroy($id)
    {
        $currency = Currency::findOrFail($id);
        abort_if($currency->is_base, 404);

        // Orders keep their currency code, so one that was used stays, switched off.
        if (Order::where('currency', $currency->code)->exists()) {
            return redirect()->route('currencies')->with('danger', "{$currency->code} has orders, so it cannot be deleted. Switch it off instead.");
        }

        $this->log($currency, 'deleted', "Currency {$currency->code} deleted.");
        $currency->delete();

        return redirect()->route('currencies')->with('success', "{$currency->code} was deleted.");
    }

    private function formData(): array
    {
        return [
            'base' => Currency::base(),
            'names' => config('shop.currency_names'),
            'symbols' => config('shop.currency_symbols'),
            'taken' => Currency::pluck('code')->all(),
        ];
    }

    private function log(Currency $currency, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'Currency',
            'model_id' => $currency->id,
            'description' => $description,
        ]);
    }
}
