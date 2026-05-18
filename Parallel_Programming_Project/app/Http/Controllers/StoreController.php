<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function index() {
        return response()->json(Store::all(), 200);
    }

    public function store(Request $request) {
        $request->validate(['name' => 'required|string|max:100']);
        
        $store = Store::create($request->all());
        return response()->json(['message' => 'Store created', 'store' => $store], 201);
    }

    public function destroy($id) {
        $store = Store::findOrFail($id);
        $store->delete();
        return response()->json(['message' => 'Store deleted'], 200);
    }

}
