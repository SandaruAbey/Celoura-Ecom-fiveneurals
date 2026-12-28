<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Notifications\SystemNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        $setting = Setting::latest()->first();
        if (! $setting || ! $setting->customer_reviews) {
            return redirect()->back()->with('danger', 'Customer reviews & comments are currently disabled.');
        }

        // Serialize competing submissions without limiting replies on the same product.
        $created = DB::transaction(function () use ($request, $validated) {
            $user = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);
            if ($user->hasReviewedProduct($validated['product_id'])) {
                return false;
            }

            $user->reviews()->create([
                'product_id' => $validated['product_id'],
                'parent_id' => null,
                'rating' => $validated['rating'],
                'comment' => trim($validated['comment']),
                'is_approved' => true,
            ]);

            return true;
        });

        if (! $created) {
            return redirect()->back()->with('danger', 'You have already rated this product. You can edit your review or add a reply below.');
        }

        return redirect(route('product.show', $validated['product_id']) . '#reviews')
            ->with('success', 'Thank you! Your rating & comment have been posted.');
    }

    public function reply(Request $request, Review $review)
    {
        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        $setting = Setting::latest()->first();
        if (! $setting || ! $setting->customer_reviews) {
            return redirect()->back()->with('danger', 'Comments & replies are currently disabled.');
        }

        $rootId = $review->parent_id ?: $review->id;

        Review::create([
            'user_id' => Auth::id(),
            'product_id' => $review->product_id,
            'parent_id' => $rootId,
            'rating' => null,
            'comment' => trim($validated['comment']),
            'is_approved' => true,
        ]);

        if ($review->user_id && (int) $review->user_id !== (int) Auth::id() && $review->user) {
            try {
                $productName = $review->product?->name ?? 'a product';
                $review->user->notify(new SystemNotification([
                    'title' => 'New Reply on Your Comment',
                    'message' => Auth::user()->name . " replied to your comment on {$productName}.",
                    'category' => 'review',
                    'action_text' => 'View Reply',
                    'action_url' => route('product.show', $review->product_id) . '#reviews',
                ]));
            } catch (\Throwable) {
                // Non-blocking notification
            }
        }

        return redirect(route('product.show', $review->product_id) . '#reviews')
            ->with('success', 'Your reply has been posted.');
    }

    public function update(Request $request, Review $review)
    {
        if ((int) $review->user_id !== (int) Auth::id()) {
            return redirect()->back()->with('danger', 'You can only edit your own review.');
        }

        $rules = ['comment' => ['required', 'string', 'max:1000']];
        if ($review->parent_id === null) {
            $rules['rating'] = ['required', 'integer', 'min:1', 'max:5'];
        }
        $validated = $request->validate($rules);

        $review->update([
            'rating' => $review->parent_id === null ? $validated['rating'] : null,
            'comment' => trim($validated['comment']),
        ]);

        return redirect(route('product.show', $review->product_id) . '#reviews')
            ->with('success', 'Your comment has been updated.');
    }

    public function destroy(Review $review)
    {
        $user = Auth::user();
        $canModerate = $user && $user->can('delete_review_management');

        if ((int) $review->user_id !== (int) Auth::id() && ! $canModerate) {
            return redirect()->back()->with('danger', 'You can only delete your own comments.');
        }

        $productId = $review->product_id;
        $review->delete();

        return redirect(route('product.show', $productId) . '#reviews')
            ->with('success', 'Comment deleted.');
    }

    public function getProductReviews(Product $product)
    {
        $reviews = $product->reviews()
            ->approved()
            ->with(['user', 'replies.user'])
            ->latest()
            ->paginate(5);

        return response()->json([
            'reviews' => $reviews,
            'average_rating' => $product->reviews->avg('rating') ?? 0,
            'total_reviews' => $product->reviews->count(),
        ]);
    }
}
