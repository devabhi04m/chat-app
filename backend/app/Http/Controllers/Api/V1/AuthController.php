<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\RefreshTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly RefreshTokenService $refreshTokens) {}

    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
        ]);

        return response()->json([
            'user' => new UserResource($user),
            ...$this->issueTokens($user),
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'user' => new UserResource($user),
            ...$this->issueTokens($user),
        ]);
    }

    public function refresh(RefreshRequest $request)
    {
        $refreshToken = $this->refreshTokens->resolve($request->validated('refresh_token'));

        if (! $refreshToken) {
            throw ValidationException::withMessages([
                'refresh_token' => ['The refresh token is invalid or has expired.'],
            ]);
        }

        $user = $refreshToken->user;
        $newRefreshToken = $this->refreshTokens->rotate($refreshToken);

        return response()->json([
            'access_token' => Auth::guard('api')->login($user),
            'refresh_token' => $newRefreshToken,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
        ]);
    }

    public function logout(Request $request)
    {
        if ($request->filled('refresh_token')) {
            $refreshToken = $this->refreshTokens->resolve($request->string('refresh_token')->toString());

            if ($refreshToken) {
                $this->refreshTokens->revoke($refreshToken);
            }
        }

        Auth::guard('api')->logout();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request)
    {
        return (new UserResource($request->user()))->response()->setStatusCode(200);
    }

    private function issueTokens(User $user): array
    {
        return [
            'access_token' => Auth::guard('api')->login($user),
            'refresh_token' => $this->refreshTokens->issue($user),
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
        ];
    }
}
