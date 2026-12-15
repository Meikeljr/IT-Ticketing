<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class UserInvitationSender
{
    /**
     * Create a fresh invitation token and email the activation link.
     */
    public function send(User $user): bool
    {
        $token = Str::random(64);

        $user->forceFill([
            'invitation_token' => hash('sha256', $token),
            'invited_at' => now(),
        ])->save();

        try {
            $user->notify(new UserInvitation($token));

            return true;
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim email undangan akun.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send the standard password reset link to an activated account.
     */
    public function sendPasswordResetLink(User $user): bool
    {
        try {
            return Password::broker()->sendResetLink([
                'email' => $user->email,
            ]) === Password::RESET_LINK_SENT;
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim tautan reset password.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
