<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedParticipant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasRole(UserRole::Participant), 403);

        if ($user->verification_status !== VerificationStatus::Approved) {
            return redirect()->route('participant.status');
        }

        return $next($request);
    }
}
