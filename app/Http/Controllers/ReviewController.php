<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Order;
use Auth;

class ReviewController extends Controller
{
     public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
        ]);

        $setting = Setting::latest()->first();
        if (!$setting || !$setting->customer_reviews) {
            return redirect()->back()->with('danger', 'Customer reviews are currently disabled.');
        }

        $existingReview = Review::where('user_id', Auth::id())
                              ->where('product_id', $request->product_id)
                              ->first();

        if ($existingReview) {
            return redirect()->back()->with('danger', 'You have already reviewed this product.');
        }

       

        $hasPurchased = Order::where('user_id', Auth::id())
                            ->whereHas('orderItems', function($query) use ($request) {
                                $query->where('product_id', $request->product_id);
                            })
                            ->exists();
        
        if (!$hasPurchased) {
            return redirect()->back()->with('danger', 'You can only review products you have purchased.');
        }

        Review::create([
            'user_id' => Auth::id(),
            'product_id' => $request->product_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'is_approved' => true,
        ]);

        return redirect()->back()->with('success', 'Your review has been submitted successfully!');
    }

    public function update(Request $request, Review $review)
    {
        if ($review->user_id != Auth::id()) {
            return redirect()->back()->with('danger', 'You can only edit your own reviews.');
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
        ]);

        $review->update([
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return redirect()->back()->with('success', 'Your review has been updated successfully!');
    }

    public function destroy(Review $review)
    {
        if ($review->user_id != Auth::id()) {
            return redirect()->back()->with('danger', 'You can only delete your own reviews.');
        }

        $review->delete();

        return redirect()->back()->with('success', 'Your review has been deleted successfully!');
    }

    public function getProductReviews(Product $product)
    {
        $reviews = $product->reviews()
                          ->approved()
                          ->with('user')
                          ->latest()
                          ->paginate(5);

        return response()->json([
            'reviews' => $reviews,
            'average_rating' => $product->reviews->avg('rating') ?? 0,
            'total_reviews' => $product->reviews->count()
        ]);
    }
}
