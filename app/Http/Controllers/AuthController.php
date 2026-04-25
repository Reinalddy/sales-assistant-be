<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Handle user login.
     *
     * @return JsonResponse
     */
    public function login(LoginRequest $request)
    {
        try {
            $user = User::where('email', $request->email)->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                return $this->error('Invalid credentials', 401);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return $this->success([
                'user' => $user,
                'token' => $token,
            ], 'Login successful');
        } catch (Throwable $e) {
            Log::error('Login Error: '.$e->getMessage(), [
                'email' => $request->email,
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->error('An error occurred during login', 500);
        }
    }

    /**
     * Register a new user (Admin only).
     *
     * @return JsonResponse
     */
    public function register(RegisterRequest $request)
    {
        DB::beginTransaction();

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role,
                'phone' => $request->phone,
            ]);

            DB::commit();

            return $this->success($user, 'User registered successfully', 201);
        } catch (Throwable $e) {
            DB::rollBack();

            Log::error('Registration Error: '.$e->getMessage(), [
                'data' => $request->validated(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->error('An error occurred during registration', 500);
        }
    }
}
