<?php

namespace App\Http\Controllers;

use App\Jobs\DecrementProductStock;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
 use Illuminate\Support\Facades\Cache;


class OrderController extends Controller
{
    public function index()
    {
        $orders = Auth::user()->orders()->latest()->get();
        return response()->json($orders, 200);
    }

    public function show($id)
    {
        $order = Auth::user()->orders()
            ->with('products')
            ->findOrFail($id);

        return response()->json($order, 200);
    }

    public function checkout(Request $request)
    {
        $user = Auth::user();
        $cart = $user->cart()->with('products')->first();

        if ($cart->products->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $totalPrice = 0;
        foreach ($cart->products as $product) {
            $totalPrice += $product->price * $product->pivot->quantity;
        }

        if ($user->balance < $totalPrice) {
            return response()->json(['message' => 'Insufficient balance'], 400);
        }

        foreach ($cart->products as $item) {
            $product = Product::find($item->id);
            $currentQty = $product->quantity;
            sleep(2);
            $product->quantity = $currentQty - $item->pivot->quantity;
            $product->save();
        }

        $user->decrement('balance', $totalPrice);

        $order = Order::create([
            'user_id' => $user->id,
            'total_price' => $totalPrice,
            'delivered' => false
        ]);

        foreach ($cart->products as $product) {
            $order->products()->attach($product->id, [
                'quantity' => $product->pivot->quantity
            ]);
        }

        $cart->products()->detach();

        return response()->json(['message' => 'Order placed successfully', 'order' => $order]);
    }

    public function checkoutSafe()
    {
        return DB::transaction(function () {
            $user = Auth::user();

            $cart = $user->cart;
            $products = DB::table('cart_items')
                ->join('products', 'cart_items.product_id', '=', 'products.id')
                ->where('cart_items.cart_id', $cart->id)
                ->select('products.id', 'products.price', 'products.quantity as stock', 'cart_items.quantity as requested_qty', 'products.name')
                ->get();

            if ($products->isEmpty()) {
                return response()->json(['message' => 'Cart is empty'], 400);
            }

            $totalPrice = 0;

            $totalPrice = $products->sum(function ($p) {
                return $p->price * $p->requested_qty;
            });

            if ($user->balance < $totalPrice) {
                return response()->json(['message' => 'Insufficient balance'], 400);
            }

            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $totalPrice,
                'delivered' => false
            ]);

            $orderItems = [];
            $now = now();

            foreach ($products as $product) {
                $dbProduct = Product::where('id', $product->id)->lockForUpdate()->first();

                if ($dbProduct->quantity < $product->requested_qty) {
                    throw new \Exception("Product {$product->name} out of stock");
                }
                $dbProduct->decrement('quantity', $product->requested_qty);

                $orderItems[] = [
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $product->requested_qty,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('order_items')->insert($orderItems);
            $user->decrement('balance', $totalPrice);

            DB::table('cart_items')->where('cart_id', $cart->id)->delete();

            return response()->json(['message' => 'Order placed successfully', 'order' => $order]);
        });
    }


public function checkoutDistributed(Request $request)
{
    $user = Auth::user();
    $cart = $user->cart()->with('products')->first();

    if (!$cart || $cart->products->isEmpty()) {
        return response()->json(['message' => 'Cart is empty'], 400);
    }
    
    $totalPrice = 0;
    $totalPrice = $cart->products->sum(function ($p) {
        return $p->price * $p->pivot->quantity;
    });

    if ($user->balance < $totalPrice) {
        return response()->json(['message' => 'Insufficient balance'], 400);
    }

    $item = $cart->products->first();
    $lockName = "lock:product:{$item->id}"; 
    $lock = Cache::lock($lockName, 10);

    if (!$lock->get()) {
        return response()->json([
            'message' => 'The product is currently being processed by another user. Please try again.'
        ], 423); 
    }

    try {
        return DB::transaction(function () use ($user, $cart, $item, $totalPrice) {
            
            $product = Product::find($item->id);

            if ($product->quantity < $item->pivot->quantity) {
                throw new \Exception("Product {$product->name} out of stock");
            }

            $product->decrement('quantity', $item->pivot->quantity);
            $user->decrement('balance', $totalPrice);

            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $totalPrice,
                'delivered' => false
            ]);

            $now = now();
            $orderItems = [];
            
            foreach ($cart->products as $cartProduct) {
                $orderItems[] = [
                    'order_id'   => $order->id,
                    'product_id' => $cartProduct->id,
                    'quantity'   => $cartProduct->pivot->quantity, 
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('order_items')->insert($orderItems);
            DB::table('cart_items')->where('cart_id', $cart->id)->delete();

            return response()->json([
                'message' => 'Order placed successfully via Distributed Lock!',
                'order' => $order
            ]);
        });

    } catch (\Exception $e) {
        return response()->json(['message' => $e->getMessage()], 400);
    } finally {
        $lock->release();
    }
}
}
