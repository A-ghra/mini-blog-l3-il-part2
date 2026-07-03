<?php

namespace App\Services;

use App\Mail\VerifyEmailMail;
use App\Models\User;

class EmailVerificationService
{
    public function __construct(
        private SafeMailService $mailService,
        private ActivityLogService $activityLogService
    ) {}

    public function send(User $user): MailDeliveryResult
    {
        $result = $this->mailService->sendStrict(new VerifyEmailMail($user), $user->email);

        if (! $result->sent) {
            try {
                $this->activityLogService->log(
                    'email_verification_failed',
                    "Échec envoi email de vérification vers {$user->email}",
                    $user,
                    'warning',
                    context: ['error' => $result->error]
                );
            } catch (\Throwable) {
                // Ne pas bloquer le flux si le journal échoue.
            }
        }

        return $result;
    }
}
