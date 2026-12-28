<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Review;
use App\Notifications\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(Request $request): View
    {
        $productId = $request->filled('product_id') ? (int) $request->query('product_id') : null;
        $rating = $request->filled('rating') ? (int) $request->query('rating') : null;
        $search = trim((string) $request->query('search', ''));

        $productsWithCounts = Product::query()
            ->withCount(['allReviews as reviews_count'])
            ->withAvg('allReviews as reviews_avg_rating', 'rating')
            ->orderByDesc('reviews_count')
            ->orderBy('name')
            ->get(['id', 'name', 'image']);

        $reviews = Review::query()
            ->whereNull('parent_id')
            ->with(['user', 'product', 'replies.user'])
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($rating && $rating >= 1 && $rating <= 5, fn ($q) => $q->where('rating', $rating))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('comment', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $like));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('reviews.admin_index', [
            'reviews' => $reviews,
            'products' => $productsWithCounts,
            'selectedProductId' => $productId,
            'selectedRating' => $rating,
            'search' => $search,
            'totalReviews' => Review::whereNull('parent_id')->count(),
            'totalReplies' => Review::whereNotNull('parent_id')->count(),
        ]);
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        $rootId = $review->parent_id ?: $review->id;

        $reply = Review::create([
            'user_id' => Auth::id(),
            'product_id' => $review->product_id,
            'parent_id' => $rootId,
            'rating' => null,
            'comment' => trim($validated['comment']),
            'is_approved' => true,
        ]);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'replied',
            'model' => 'Review',
            'model_id' => $reply->id,
            'description' => "Replied to customer review #{$rootId} on product #{$review->product_id}.",
        ]);

        if ($review->user_id && (int) $review->user_id !== (int) Auth::id() && $review->user) {
            try {
                $productName = $review->product?->name ?? 'your product';
                $review->user->notify(new SystemNotification([
                    'title' => 'Official Reply to Your Review',
                    'message' => brand()->siteName() . " replied to your review on {$productName}.",
                    'category' => 'review',
                    'action_text' => 'View Reply',
                    'action_url' => route('product.show', $review->product_id) . '#reviews',
                ]));
            } catch (\Throwable) {
                // Non-blocking
            }
        }

        return back()->with('success', 'Official reply posted.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $isReply = $review->parent_id !== null;
        $id = $review->id;
        $review->delete();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'deleted',
            'model' => 'Review',
            'model_id' => $id,
            'description' => ($isReply ? 'Deleted comment reply' : 'Deleted product review') . " #{$id}.",
        ]);

        return back()->with('success', ($isReply ? 'Reply' : 'Review & replies') . ' deleted.');
    }
}
