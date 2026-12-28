<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * One customer search on the store. `search_term` is what they typed (cut to 100 characters),
 * `term` is the tidied form the report groups by, `results_count` is how many products it found.
 */
class SearchTracking extends Model
{
    use Prunable;

    public const MAX_LENGTH = 100;

    /** A repeat of the same term by the same visitor within this time counts once (paging, sorting, filters). */
    public const REPEAT_MINUTES = 30;

    /** Searches older than this are deleted by the scheduler's model:prune. */
    public const KEEP_MONTHS = 12;

    protected $fillable = [
        'search_term',
        'term',
        'results_count',
        'user_id',
    ];

    protected $casts = [
        'results_count' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function normalise(?string $text): string
    {
        $text = Str::of((string) $text)->squish()->lower()->value();

        return mb_substr($text, 0, self::MAX_LENGTH);
    }

    /**
     * Saves a search from the store, once per visitor and term, and never for staff or search engines.
     */
    public static function record(Request $request, string $typed, int $results): void
    {
        $term = self::normalise($typed);
        if ($term === '') {
            return;
        }

        $user = Auth::user();
        if ($user && ! $user->hasRole('user')) {
            return; // Staff checking the store would distort the report.
        }

        if (preg_match('/bot|crawl|spider|slurp|preview|monitor|headless/i', (string) $request->userAgent())) {
            return;
        }

        if ($request->hasSession()) {
            $key = 'search_logged.'.md5($term);
            $last = $request->session()->get($key);
            if ($last && now()->timestamp - $last < self::REPEAT_MINUTES * 60) {
                return;
            }
            $request->session()->put($key, now()->timestamp);
        }

        self::create([
            'search_term' => mb_substr(Str::squish($typed), 0, self::MAX_LENGTH),
            'term' => $term,
            'results_count' => $results,
            'user_id' => $user?->id,
        ]);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(self::KEEP_MONTHS));
    }
}
