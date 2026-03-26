<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendMagicLinkMailJob;
use App\Jobs\SendOtpMailJob;
use App\Models\Invitation;
use App\Models\OtpToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    private const OTP_MAX_REQUESTS = 5;

    private const OTP_MAX_BAD_ATTEMPTS = 3;

    public function sendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($data['email']);

        if (Cache::has('otp:verify-lock:' . $email)) {
            return response()->json(['message' => 'Account temporarily locked. Try again later.'], 423);
        }

        $rateKey = 'otp:request:' . $email;
        if (RateLimiter::tooManyAttempts($rateKey, self::OTP_MAX_REQUESTS)) {
            return response()->json(['message' => 'Too many OTP requests. Try again later.'], 429);
        }

        RateLimiter::hit($rateKey, self::OTP_TTL_MINUTES * 60);

        $lock = Cache::lock('otp:issue-lock:' . $email, 5);
        if (! $lock->get()) {
            return response()->json(['message' => 'Please retry OTP request.'], 409);
        }

        try {
            $otp = (string) random_int(100000, 999999);
            Cache::put('otp:code:' . $email, $otp, now()->addMinutes(self::OTP_TTL_MINUTES));

            OtpToken::updateOrCreate(
                ['email' => $email],
                [
                    'token' => $otp,
                    'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                    'attempts' => 0,
                    'request_count' => self::OTP_MAX_REQUESTS - RateLimiter::remaining($rateKey, self::OTP_MAX_REQUESTS),
                    'locked_until' => null,
                ]
            );

            SendOtpMailJob::dispatch($email, $otp)->onQueue('emails');
        } finally {
            optional($lock)->release();
        }

        return response()->json(['message' => 'OTP sent successfully.'], 200);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        $email = strtolower($data['email']);
        $record = OtpToken::where('email', $email)->first();
        if (! $record) {
            return response()->json(['message' => 'OTP not found.'], 404);
        }

        if ($record->locked_until && now()->lt($record->locked_until)) {
            return response()->json(['message' => 'Account temporarily locked due to invalid attempts.'], 423);
        }

        if (Cache::has('otp:verify-lock:' . $email)) {
            return response()->json(['message' => 'Account temporarily locked due to invalid attempts.'], 423);
        }

        $cachedOtp = Cache::get('otp:code:' . $email);
        if (! $cachedOtp || $cachedOtp !== $data['otp']) {
            $badAttemptKey = 'otp:bad:' . $email;
            RateLimiter::hit($badAttemptKey, self::OTP_TTL_MINUTES * 60);

            $record->attempts = (int) $record->attempts + 1;
            if ($record->attempts >= self::OTP_MAX_BAD_ATTEMPTS || RateLimiter::tooManyAttempts($badAttemptKey, self::OTP_MAX_BAD_ATTEMPTS)) {
                $record->locked_until = now()->addMinutes(self::OTP_TTL_MINUTES);
                Cache::put('otp:verify-lock:' . $email, true, now()->addMinutes(self::OTP_TTL_MINUTES));
            }
            $record->save();

            return response()->json(['message' => 'Invalid OTP.'], 422);
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => Str::before($email, '@'),
                'role' => 'Recruiter',
                'is_active' => true,
            ]
        );

        if (in_array($user->role, ['Admin', 'Recruiter', 'Author'], true) && ! $user->hasRole($user->role)) {
            $user->syncRoles([$user->role]);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'User is inactive.'], 403);
        }

        Cache::forget('otp:code:' . $email);
        Cache::forget('otp:verify-lock:' . $email);
        RateLimiter::clear('otp:bad:' . $email);
        RateLimiter::clear('otp:request:' . $email);
        $record->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
        ]);
    }

    public function createMagicLink(Request $request): JsonResponse
    {
        $request->validate([
            'test_id' => ['required', 'integer', 'exists:tests,id'],
            'candidate_email' => ['required', 'email'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $invitation = Invitation::create([
            'test_id' => $request->integer('test_id'),
            'candidate_email' => strtolower($request->string('candidate_email')->toString()),
            'token' => Str::random(64),
            'status' => 'sent',
            'expires_at' => now()->addDays($request->integer('expires_in_days', 7)),
        ]);

        $assessmentUrl = url('/magic/' . $invitation->token);
        SendMagicLinkMailJob::dispatch(
            $invitation->candidate_email,
            $assessmentUrl,
            $invitation->test?->title ?? 'Assessment'
        )->onQueue('emails');

        return response()->json([
            'token' => $invitation->token,
            'url' => $assessmentUrl,
            'message' => 'Magic link generated and queued for email delivery.',
        ]);
    }

    public function consumeMagicLink(string $token): JsonResponse
    {
        $invitation = Invitation::with('test')->where('token', $token)->first();
        if (! $invitation || now()->gt($invitation->expires_at)) {
            return response()->json(['message' => 'Invalid or expired link.'], 422);
        }

        if ($invitation->status === 'sent') {
            $invitation->update(['status' => 'opened', 'opened_at' => now()]);
        }

        $user = User::firstOrCreate(
            ['email' => $invitation->candidate_email],
            [
                'name' => Str::before($invitation->candidate_email, '@'),
                'role' => 'Candidate',
                'is_active' => true,
            ]
        );

        $tokenValue = $user->createToken('candidate-session')->plainTextToken;

        return response()->json([
            'token' => $tokenValue,
            'user' => $this->userPayload($user),
            'invitation' => $invitation,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->userPayload($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('roles', 'permissions');

        return array_merge($user->toArray(), [
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'roles' => $user->getRoleNames()->values(),
        ]);
    }
}
