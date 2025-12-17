<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Models\Tenant;
use App\Enums\SystemRole;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Http\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\TenantResource;
use Laravel\Passport\Bridge\ClientRepository;
use App\Jobs\SendVerificationEmail;

class AuthController extends Controller
{

    /**
     * Register a new user and create tenant
     */
    public function register(RegisterRequest $request) 
    {
        $input = $request->validated();
        
        $name = data_get($input, 'name');
        $email = data_get($input, 'email');
        $password = data_get($input, 'password');
        $languageCode = data_get($input, 'language_code');

        // Generate 6-digit verification code
        $verificationCode = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        
        $tenant = Tenant::create([
            'verification_code' => $verificationCode,
            'verification_code_expires_at' => now()->addMinutes(30)
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'language_code' => $languageCode
        ]);

        $user->assignRole(SystemRole::OWNER);
        $user->givePermissionTo(Role::findByName(SystemRole::OWNER->value, 'api')->permissions);

        $user->loadPermissionNames();

        // Dispatch verification email
        SendVerificationEmail::dispatch($email, $verificationCode);

        return UserResource::make($user)->additional([
            'meta' => [
                'tenant' => new TenantResource($tenant),
                'token' => $user->createToken('Calendar App')->accessToken,
                'message' => 'Please check your email for the verification code'
            ]
        ]);
    }

    /**
     * Login user and return token with tenant info
     */
    public function login(LoginRequest $request)
    {
        $input = $request->validated();
        
        $email = data_get($input, 'email');
        $password = data_get($input, 'password');

        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials',
                'message_code' => 'invalid_credentials',
            ], 401);
        }

        $tenant = $user->tenant;
        
        // Check if tenant is verified
        if (!$tenant->email_verified_at) {
            return response()->json([
                'message' => 'Tenant is not verified yet, please check your email for the verification code.',
                'message_code' => 'tenant_email_not_verified',
            ], 403);
        }
        
        $user->loadPermissionNames();

        return UserResource::make($user)->additional([
            'meta' => [
                'tenant' => new TenantResource($tenant),
                'token' => $user->createToken('Calendar App')->accessToken
            ]
        ]);
    }

    /**
     * Get authenticated user
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadPermissionNames();

        return response()->json([
            'status' => true,
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Logout user (revoke token)
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->token()->revoke();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully'
        ]);
    }
    
    /**
     * Verify tenant with verification code
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'code' => ['required', 'string', 'size:6']
        ]);
        
        $email = data_get($request->all(), 'email');
        $code = data_get($request->all(), 'code');
        
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            return response()->json([
                'message' => 'User not found',
                'message_code' => 'user_not_found'
            ], 404);
        }
        
        $tenant = $user->tenant;
        
        // Check if already verified
        if ($tenant->email_verified_at) {
            return response()->json([
                'message' => 'Tenant already verified',
                'message_code' => 'already_verified'
            ], 400);
        }
        
        // Check if code matches
        if ($tenant->verification_code !== $code) {
            return response()->json([
                'message' => 'Invalid verification code',
                'message_code' => 'invalid_code'
            ], 400);
        }
        
        // Check if code expired
        if ($tenant->verification_code_expires_at && $tenant->verification_code_expires_at->isPast()) {
            return response()->json([
                'message' => 'Verification code has expired',
                'message_code' => 'code_expired'
            ], 400);
        }
        
        // Mark as verified
        $tenant->update([
            'email_verified_at' => now(),
            'verification_code' => null,
            'verification_code_expires_at' => null
        ]);
        
        $user->loadPermissionNames();
        
        return response()->json([
            'status' => true,
            'message' => 'Tenant verified successfully',
            'data' => new UserResource($user),
            'meta' => [
                'tenant' => new TenantResource($tenant),
                'token' => $user->createToken('Calendar App')->accessToken
            ]
        ]);
    }
}