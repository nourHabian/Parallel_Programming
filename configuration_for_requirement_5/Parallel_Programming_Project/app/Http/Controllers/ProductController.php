<?php

namespace App\Http\Controllers;

use App\Mail\ProductMail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json(
            Cache::remember('products.page.' . request('page', 1), 3600, function () {
                return Product::select([
                    'id',
                    'name',
                    'price',
                    'quantity',
                    'store_id'
                ])
                    ->with('store:id,name')
                    ->paginate(20);
            })
        );
    }

    public function getByStore($storeId)
    {
        $products = Product::where('store_id', $storeId)->get();
        return response()->json($products, 200);
    }

    public function show($id)
    {
        $product = Product::with('store')->findOrFail($id);
        return response()->json($product, 200);
    }

    public function store(Request $request)
    {
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'name'     => 'required|string|max:100',
            'quantity' => 'required|integer|min:0',
            'price'    => 'required|numeric|min:0',
        ]);

        $product = Product::create($request->all());

        $users = User::all();
        foreach ($users as $user) {
            Mail::to($user->email)->queue(new ProductMail($user));
        }

        return response()->json(['message' => 'Product added', 'product' => $product], 201);
    }

    public function updateQuantity(Request $request, $id)
    {
        $request->validate(['quantity' => 'required|integer|min:0']);

        $product = Product::findOrFail($id);
        $product->update(['quantity' => $request->quantity]);

        return response()->json(['message' => 'Quantity updated', 'product' => $product]);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();
        return response()->json(['message' => 'Product deleted']);
    }

    public function top()
    {
        return Cache::remember('top_products', 3600, function () {
            logger('CACHE HIT TEST');
            return Product::select(
                'products.id',
                'products.name',
                DB::raw('SUM(order_items.quantity) as total_ordered')
            )
                ->join('order_items', 'products.id', '=', 'order_items.product_id')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.delivered', true)
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('total_ordered')
                ->get()->map(fn($x) => [
                    'id' => $x->id,
                    'name' => $x->name,
                    'total_ordered' => $x->total_ordered
                ]);
        });
    }
}
