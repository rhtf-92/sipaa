<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $user = $this->authenticate($request);
        $token = $user->createToken('auth-token', ['*'], now()->addMinutes(config('sanctum.expiration')));

        return response()->json([
            'message' => 'Login exitoso',
            'user' => $this->identity($user),
            'token' => $token->plainTextToken,
        ])->header('Cache-Control', 'no-store');
    }

    public function loginSession(Request $request): JsonResponse
    {
        $user = $this->authenticate($request);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $this->me($request);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } elseif ($request->hasSession()) {
            return $this->logoutSession($request);
        }

        return response()->json(['message' => 'Logout exitoso']);
    }

    public function logoutSession(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logout exitoso']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->identity($request->user())])
            ->header('Cache-Control', 'no-store');
    }

    private function authenticate(Request $request): User
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        if (Hash::needsRehash($user->password)) {
            $user->update(['password' => $credentials['password']]);
        }

        return $user;
    }

    private function identity(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ];
    }
}
