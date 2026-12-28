<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SearchTracking;
use App\Services\DashboardReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * What customers search for on the store. Searches are grouped by their tidied term, so "Cinnamon" and
 * " cinnamon " count together. Each visitor's repeat of a term within 30 minutes counts once (SearchTracking::record).
 */
class SearchTrackingController extends Controller
{
    public const TABS = [
        'top' => 'Top searches',
        'none' => 'No results',
        'recent' => 'Recent',
    ];

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        [$start, $end, $previousStart] = $this->range($filters['period']);

        $current = fn () => SearchTracking::whereBetween('created_at', [$start, $end]);
        $previous = fn () => SearchTracking::where('created_at', '>=', $previousStart)->where('created_at', '<', $start);

        $metrics = [
            'searches' => $this->metric($current()->count(), $previous()->count()),
            'terms' => $this->metric($current()->distinct()->count('term'), $previous()->distinct()->count('term')),
            'none' => $this->metric(
                $this->share($current()->where('results_count', 0)->count(), $current()->count()),
                $this->share($previous()->where('results_count', 0)->count(), $previous()->count()),
            ),
        ];

        $base = $current()->when($filters['search'] !== '', fn ($query) => $query->where('term', 'like', '%'.$this->escapeLike(SearchTracking::normalise($filters['search'])).'%'));

        if ($filters['tab'] === 'recent') {
            $rows = (clone $base)->with(['user:id,name,email', 'user.roles'])->latest()->latest('id')->paginate(25)->withQueryString();
        } else {
            $rows = $this->grouped(clone $base, $filters['tab'] === 'none')->paginate(25)->withQueryString();
            $this->addLatestDetails($rows->getCollection(), $filters['tab'] === 'none');
        }

        return view('search_trackings.index', $filters + [
            'rows' => $rows,
            'metrics' => $metrics,
            'periodLabel' => DashboardReport::PERIODS[$filters['period']],
            'totalSearches' => $metrics['searches']['value'],
            'tabCounts' => [
                'top' => $current()->distinct()->count('term'),
                'none' => $current()->where('results_count', 0)->distinct()->count('term'),
                'recent' => $metrics['searches']['value'],
            ],
            'everSearched' => SearchTracking::exists(),
        ]);
    }

    /**
     * The same list as the page, as a CSV file.
     */
    public function export(Request $request)
    {
        $filters = $this->filters($request);
        [$start, $end] = $this->range($filters['period']);
        $base = SearchTracking::whereBetween('created_at', [$start, $end])
            ->when($filters['search'] !== '', fn ($query) => $query->where('term', 'like', '%'.$this->escapeLike(SearchTracking::normalise($filters['search'])).'%'));

        $name = 'search-terms-'.$filters['tab'].'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($base, $filters) {
            $out = fopen('php://output', 'w');
            $cell = fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;

            if ($filters['tab'] === 'recent') {
                fputcsv($out, ['Searched for', 'Results', 'Customer', 'Email', 'Date']);
                $base->with('user:id,name,email')->latest()->latest('id')->chunk(1000, function ($rows) use ($out, $cell) {
                    foreach ($rows as $row) {
                        fputcsv($out, array_map($cell, [$row->search_term, $row->results_count, $row->user?->name ?? 'Guest', $row->user?->email ?? '', $row->created_at->format('Y-m-d H:i')]));
                    }
                });
            } else {
                fputcsv($out, ['Search term', 'Searches', 'Results last time', 'Last searched']);
                $rows = $this->grouped($base, $filters['tab'] === 'none')->get();
                $this->addLatestDetails($rows, false);
                foreach ($rows as $row) {
                    fputcsv($out, array_map($cell, [$row->label, $row->searches, $row->last_results, CarbonImmutable::parse($row->last_at)->format('Y-m-d H:i')]));
                }
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        return [
            'period' => array_key_exists($text('period'), DashboardReport::PERIODS) ? $text('period') : DashboardReport::DEFAULT_PERIOD,
            'tab' => array_key_exists($text('tab'), self::TABS) ? $text('tab') : 'top',
            'search' => mb_substr($text('search'), 0, SearchTracking::MAX_LENGTH),
        ];
    }

    /**
     * The chosen period and the one of the same length before it, matching the dashboard.
     */
    private function range(string $period): array
    {
        $today = CarbonImmutable::now()->startOfDay();
        $end = $today->addDay()->subSecond();

        if ($period === '12m') {
            $start = $today->startOfMonth()->subMonths(11);

            return [$start, $end, $start->subMonths(12)];
        }

        $start = $today->subDays((int) $period - 1);

        return [$start, $end, $start->subDays((int) $period)];
    }

    private function grouped(Builder $query, bool $noResultsOnly): Builder
    {
        return $query
            ->when($noResultsOnly, fn ($query) => $query->where('results_count', 0))
            ->selectRaw('term, COUNT(*) as searches, MAX(created_at) as last_at, MAX(id) as last_id')
            ->groupBy('term')
            ->orderByDesc('searches')
            ->orderByDesc('last_at');
    }

    /**
     * Adds how the term was last typed and what it found, and for "No results" whether the store finds it now.
     */
    private function addLatestDetails(Collection $rows, bool $checkNow): void
    {
        $latest = SearchTracking::whereIn('id', $rows->pluck('last_id'))->get()->keyBy('id');

        foreach ($rows as $row) {
            $last = $latest->get($row->last_id);
            $row->label = $last?->search_term ?? $row->term;
            $row->last_results = $last?->results_count;
            $row->finds_now = $checkNow ? $this->storeMatches($row->term) : null;
        }
    }

    /**
     * How many products a customer would find for this term today, with the same rule as the store's search.
     */
    private function storeMatches(string $term): int
    {
        return Product::onStore()
            ->where(fn ($query) => $query->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%"))
            ->count();
    }

    private function metric(float|int $value, float|int $previous): array
    {
        $change = $previous > 0 ? (int) round(($value - $previous) / $previous * 100) : null;

        return ['value' => $value, 'previous' => $previous, 'change' => $change, 'series' => []];
    }

    private function share(int $part, int $whole): float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : 0;
    }

    private function escapeLike(string $text): string
    {
        return addcslashes($text, '\\%_');
    }
}
