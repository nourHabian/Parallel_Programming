<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function index() {
        $user = Auth::user();
        $cart = $user->cart()->with('products')->first();
        
        $totalPrice = $cart->products->sum(function ($product) {
            return $product->price * $product->pivot->quantity;
        });

        return response()->json([
            'cart_id' => $cart->id,
            'items' => $cart->products,
            'total_price' => $totalPrice
        ]);
    }

    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1',
        ]);

        $user = Auth::user();
        $cart = $user->cart;
        $product = Product::findOrFail($request->product_id);

        $existingItem = $cart->products()->where('product_id', $product->id)->first();

        if ($existingItem) {
            $cart->products()->updateExistingPivot($product->id, [
                'quantity' => $existingItem->pivot->quantity + $request->quantity
            ]);
        } else {
            $cart->products()->attach($product->id, [
                'quantity' => $request->quantity
            ]);
        }

        return response()->json(['message' => 'Product added to cart successfully']);
    }

    public function removeFromCart($productId)
    {
        $cart = Auth::user()->cart;
        
        $cart->products()->detach($productId);

        return response()->json(['message' => 'Product removed from cart']);
    }


}
