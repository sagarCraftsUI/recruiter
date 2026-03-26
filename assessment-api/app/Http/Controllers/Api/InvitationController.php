<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendMagicLinkMailJob;
use App\Models\Invitation;
use App\Models\Test;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function index(Test $test): JsonResponse
    {
        $this->authorize('view', $test);

        return response()->json(
            $test->invitations()->latest()->get()
        );
    }

    public function store(Request $request, Test $test): JsonResponse
    {
        $this->authorize('invite', $test);

        $data = $request->validate([
            'emails' => ['required', 'array', 'min:1'],
            'emails.*' => ['email'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $expiresAt = now()->addDays($data['expires_in_days'] ?? 7);
        $sent = 0;

        foreach ($data['emails'] as $email) {
            $invitation = Invitation::create([
                'test_id' => $test->id,
                'candidate_email' => strtolower($email),
                'token' => Str::random(64),
                'status' => 'sent',
                'expires_at' => $expiresAt,
            ]);

            $assessmentUrl = config('app.frontend_url', config('app.url')) . '/magic/' . $invitation->token;
            SendMagicLinkMailJob::dispatch(
                $invitation->candidate_email,
                $assessmentUrl,
                $test->title
            )->onQueue('emails');

            $sent++;
        }

        return response()->json(['sent' => $sent], 201);
    }

    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'test_id' => ['required', 'integer', 'exists:tests,id'],
            'emails_csv' => ['nullable', 'string'],
            'emails' => ['nullable', 'array'],
            'emails.*' => ['email'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $emails = $data['emails'] ?? [];
        if (! empty($data['emails_csv'])) {
            $parsed = preg_split('/[\n,]+/', $data['emails_csv']);
            $emails = array_merge($emails, array_filter(array_map('trim', $parsed)));
        }
        $emails = array_values(array_unique($emails));

        $test = Test::findOrFail($data['test_id']);
        $this->authorize('invite', $test);

        $expiresAt = now()->addDays($data['expires_in_days'] ?? 7);
        $sent = 0;

        foreach ($emails as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $invitation = Invitation::create([
                'test_id' => $test->id,
                'candidate_email' => strtolower($email),
                'token' => Str::random(64),
                'status' => 'sent',
                'expires_at' => $expiresAt,
            ]);

            $assessmentUrl = config('app.frontend_url', config('app.url')) . '/magic/' . $invitation->token;
            SendMagicLinkMailJob::dispatch(
                $invitation->candidate_email,
                $assessmentUrl,
                $test->title
            )->onQueue('emails');

            $sent++;
        }

        return response()->json(['sent' => $sent]);
    }
}
