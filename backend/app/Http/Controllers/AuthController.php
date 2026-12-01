<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Bcrypt hash of a random string that matches no account. Checked when the
     * e-mail is unknown, so both login failures take the same time (no timing attack).
     */
    private const DUMMY_HASH = '$2y$12$iVKo3FhVhtg5EVKYaP1vm.LvF6Hscr.OWZ4frtIlbFTSayOtgTIIC';

    /**
     * Register a new user account.
     */
    public function register(RegisterRequest $request): UserResource
    {
        $user = User::create($request->validated());

        return new UserResource($user);
    }

    /** Log in with e-mail and password and issue a Sanctum API token. */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::where('email', $credentials['email'])->first();

        // Always run bcrypt, even for unknown e-mails, to keep response time constant.
        $passwordValid = Hash::check(
            $credentials['password'],
            $user?->password ?? self::DUMMY_HASH,
        );

        if ($user === null || ! $passwordValid) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Revoke the token used for the current request (logout on this device only).
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
