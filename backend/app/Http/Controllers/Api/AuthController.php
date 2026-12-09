<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\Role;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function __construct(private OtpService $otps)
    {
    }
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(['vendor', 'charity', 'recipient'])],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'picture_with_id' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],


            'vendor_name' => ['required_if:role,vendor', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],


            'charity_name' => ['required_if:role,charity', 'string', 'max:255'],


            'permit' => ['required_if:role,vendor,charity', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $role = Role::where('role_name', $data['role'])->firstOrFail();


        $idPath = $request->file('picture_with_id')->store('verifications/ids', 'local');
        $permitPath = $request->hasFile('permit')
            ? $request->file('permit')->store('verifications/permits', 'local')
            : null;

        $user = DB::transaction(function () use ($data, $role, $idPath, $permitPath) {
            $user = User::create([
                'role_id' => $role->id,
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone_number' => $data['phone_number'] ?? null,
                'password' => $data['password'], // hashed automatically by User casts
                'picture_with_id' => $idPath,
            ]);

            if ($data['role'] === 'vendor') {
                $user->vendorProfile()->create([
                    'vendor_name' => $data['vendor_name'],
                    'address' => $data['address'] ?? null,
                    'description' => $data['description'] ?? null,
                    'permit_path' => $permitPath,
                    'is_verified' => 'pending',
                    'is_active' => true,
                ]);
            }

            if ($data['role'] === 'charity') {
                $user->charityProfile()->create([
                    'charity_name' => $data['charity_name'],
                    'permit_path' => $permitPath,
                    'is_verified' => 'pending',
                    'is_active' => true,
                ]);
            }

            return $user;
        });

        return response()->json([
            'message' => 'Registration submitted. Your account is pending admin verification.',
            'user' => new UserResource($user->load(['role', 'vendorProfile', 'charityProfile'])),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();


        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        if (!$user->is_active) {
            return response()->json(['message' => 'This account has been deactivated.'], 403);
        }

        $this->otps->issue($user);              // no token yet

        return response()->json([
            'message' => 'A verification code has been sent to your email.',
            'otp_required' => true,
            'email' => $user->email,
            'resend_in' => config('pegay.otp.resend_seconds'),
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !$user->is_active || !$this->otps->verify($user, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => ['The code is invalid or has expired.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken('pegay-spa')->plainTextToken,
            'user' => new UserResource($user->load('role')),
        ]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $data['email'])->first();

        if ($user && $user->is_active) {
            $wait = $this->otps->secondsUntilResend($user);

            if ($wait > 0) {
                return response()->json([
                    'message' => "Please wait {$wait} seconds before requesting a new code.",
                    'retry_after' => $wait,
                ], 429);
            }

            $this->otps->issue($user);
        }

        return response()->json(['message' => 'If the account exists, a new code has been sent.']);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role'));
    }
}