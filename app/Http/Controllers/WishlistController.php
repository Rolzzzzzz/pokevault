<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\WishlistItem;
use App\Support\Grading;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WishlistController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'card_id' => ['required', 'integer', 'exists:cards,id'],
            'grade_key' => ['nullable', Rule::in(Grading::keys())],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        WishlistItem::updateOrCreate(
            ['user_id' => $request->user()->id, 'card_id' => $data['card_id'], 'grade_key' => $data['grade_key'] ?? null],
            ['max_price' => $data['max_price'] ?? null, 'alert' => true]
        );

        $status = Card::find($data['card_id'])->name.' is on your wishlist.';

        // From the wishlist tab stay there, from a card or listing go back to it
        return $request->boolean('stay')
            ? back()->with('status', $status)
            : redirect()->route('marketplace.index', ['tab' => 'wishlist'])->with('status', $status);
    }

    public function destroy(Request $request, WishlistItem $wish)
    {
        abort_unless((int) $wish->user_id === (int) $request->user()->id, 404);
        $wish->delete();

        return back()->with('status', 'Removed from your wishlist.');
    }
}
