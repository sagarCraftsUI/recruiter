<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Question;
use App\Models\Test;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        // Candidate — return their own assessment history
        if ($user->hasRole('Candidate')) {
            $invitations = Invitation::where('candidate_email', $user->email)
                ->with('test:id,title')
                ->orderByDesc('updated_at')
                ->get(['id', 'test_id', 'status', 'expires_at', 'completed_at']);

            return response()->json([
                'role'        => 'Candidate',
                'invitations' => $invitations,
            ]);
        }

        // Recruiter / Author / Admin
        $recent = Invitation::with('test:id,title')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'test_id', 'candidate_email', 'status', 'created_at', 'completed_at']);

        return response()->json([
            'role'               => $user->getRoleNames()->first(),
            'total_questions'    => Question::count(),
            'active_tests'       => Test::count(),
            'invitations_sent'   => Invitation::count(),
            'completed'          => Invitation::where('status', 'completed')->count(),
            'recent_invitations' => $recent,
        ]);
    }
}
