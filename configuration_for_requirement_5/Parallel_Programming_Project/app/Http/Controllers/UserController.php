<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function register(Request $request)
    {
        $validate = $request->validate([
            'name' => 'required|string|max:40',
            'email' => 'required|string|email|unique:users,email|max:40',
            'password' => 'required|string|min:5|confirmed'
        ]);
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->CreateToken('user_active')->plainTextToken;
        $user->cart()->create();

        return response()->json([
            'message' => 'register successful',
            'token' => $token
        ], 201);
    }

    public function login(Request $request)
    {
        $validate = $request->validate([
            'email' => 'required|email|string',
            'password' => 'required|string'
        ]);
        if (!Auth::attempt($request->only('email', 'password')))
            return response()->json(['message' => 'invalid email or password'], 401);
        $user = Auth::user();
        $token = $user->CreateToken('user_active')->plainTextToken;
        return response()->json([
            'message' => 'login successful',
            'token' => $token
        ], 200);
    }
}
