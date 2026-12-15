<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptInvitationRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    /**
     * Show the set-password form for a valid invitation link.
     */
    public function show(User $user, string $token): Response
    {
        $this->ensureValidInvitation($user, $token);

        return Inertia::render('auth/accept-invitation', [
            'userId' => $user->id,
            'token' => $token,
            'name' => $user->name,
            'email' => $user->email,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Store the password chosen by the invited user.
     */
    public function accept(AcceptInvitationRequest $request, User $user, string $token): RedirectResponse
    {
        $this->ensureValidInvitation($user, $token);

        DB::transaction(function () use ($request, $user): void {
            $user->forceFill([
                'password' => $request->string('password')->value(),
                'password_set_at' => now(),
                'invitation_token' => null,
            ])->save();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Password berhasil dibuat. Silakan masuk.'),
        ]);

        return to_route('login');
    }

    /**
     * Reject expired, used, or unknown invitation links.
     */
    private function ensureValidInvitation(User $user, string $token): void
    {
        abort_unless(
            $user->hasValidInvitation($token),
            403,
            'Tautan undangan tidak valid atau sudah kedaluwarsa.',
        );
    }
}
