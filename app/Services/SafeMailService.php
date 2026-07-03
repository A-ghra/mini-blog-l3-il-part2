<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SafeMailService
{
    /**
     * Envoi strict : succès uniquement si le transport principal (SMTP) réussit.
     * Pas de fallback silencieux vers les logs.
     */
    public function sendStrict(Mailable $mailable, string $recipient): MailDeliveryResult
    {
        $mailer = $this->resolveDeliveryMailer();

        Log::info('Début envoi email strict.', [
            'recipient' => $recipient,
            'mailable' => $mailable::class,
            'mailer' => $mailer,
        ]);

        Log::info('SMTP config test', [
            'host' => config('mail.mailers.smtp.host'),
            'user' => config('mail.mailers.smtp.username'),
        ]);

        $lastException = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                Mail::mailer($mailer)->to($recipient)->sendNow($mailable);

                Log::info('Email strict envoyé avec succès.', [
                    'recipient' => $recipient,
                    'mailable' => $mailable::class,
                    'mailer' => $mailer,
                    'attempt' => $attempt,
                ]);

                return MailDeliveryResult::success();
            } catch (\Throwable $exception) {
                $lastException = $exception;

                Log::warning('Tentative envoi email strict échouée.', [
                    'recipient' => $recipient,
                    'mailable' => $mailable::class,
                    'mailer' => $mailer,
                    'attempt' => $attempt,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        Log::error('Échec envoi email strict.', [
            'recipient' => $recipient,
            'mailable' => $mailable::class,
            'mailer' => $mailer,
            'error' => $lastException?->getMessage(),
        ]);

        return MailDeliveryResult::failure($lastException?->getMessage() ?? 'Erreur inconnue');
    }

    /**
     * Dispatch un email : envoi immédiat en sync, file d'attente en production.
     */
    public function dispatch(Mailable $mailable, string $recipient): void
    {
        if ($this->shouldSendImmediately()) {
            $this->send($mailable, $recipient);
        } else {
            $this->queue($mailable, $recipient);
        }
    }

    /**
     * @deprecated Utiliser dispatch()
     */
    public function queue(Mailable $mailable, string $recipient): void
    {
        Log::info('Mise en file d\'attente email.', [
            'recipient' => $recipient,
            'mailable' => $mailable::class,
            'queue' => config('queue.default'),
        ]);

        try {
            Mail::to($recipient)->queue($mailable);

            Log::info('Email mis en file d\'attente avec succès.', [
                'recipient' => $recipient,
                'mailable' => $mailable::class,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Impossible de mettre l\'email en file d\'attente.', [
                'recipient' => $recipient,
                'mailable' => $mailable::class,
                'error' => $exception->getMessage(),
            ]);

            $this->sendToLogMailer($mailable, $recipient, $exception);
        }
    }

    /**
     * Envoi immédiat tolérant aux erreurs (fallback log).
     */
    public function send(Mailable $mailable, string $recipient): void
    {
        Log::info('Début envoi email.', [
            'recipient' => $recipient,
            'mailable' => $mailable::class,
            'mailer' => config('mail.default'),
        ]);

        Log::info('SMTP config test', [
            'host' => config('mail.mailers.smtp.host'),
            'user' => config('mail.mailers.smtp.username'),
        ]);

        try {
            $mailer = $this->resolveDeliveryMailer();
            Mail::mailer($mailer)->to($recipient)->sendNow($mailable);

            Log::info('Email envoyé avec succès.', [
                'recipient' => $recipient,
                'mailable' => $mailable::class,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Échec envoi email SMTP.', [
                'recipient' => $recipient,
                'mailable' => $mailable::class,
                'error' => $exception->getMessage(),
            ]);

            $this->sendToLogMailer($mailable, $recipient, $exception);
        }
    }

    public function isConfigured(): bool
    {
        $mailer = config('mail.default');

        if (in_array($mailer, ['log', 'array'], true)) {
            return false;
        }

        if ($mailer === 'smtp' || $mailer === 'failover') {
            return ! empty(config('mail.mailers.smtp.username'))
                && ! empty(config('mail.mailers.smtp.password'));
        }

        return true;
    }

    private function shouldSendImmediately(): bool
    {
        return config('queue.default') === 'sync';
    }

    /**
     * Transport utilisé pour un envoi « réel » (SMTP, pas failover/log).
     */
    private function resolveDeliveryMailer(): string
    {
        $default = config('mail.default');

        if ($default === 'failover') {
            return config('mail.mailers.failover.mailers.0', 'smtp');
        }

        return $default;
    }

    private function sendToLogMailer(Mailable $mailable, string $recipient, \Throwable $original): void
    {
        if (config('mail.default') === 'log') {
            return;
        }

        try {
            Mail::mailer('log')->to($recipient)->sendNow($mailable);
            Log::warning('Email sauvegardé dans les logs (fallback).', [
                'recipient' => $recipient,
                'mailable' => $mailable::class,
            ]);
        } catch (\Throwable $fallback) {
            Log::error('Fallback log mailer failed.', [
                'recipient' => $recipient,
                'original' => $original->getMessage(),
                'fallback' => $fallback->getMessage(),
            ]);
        }
    }

    public function logPasswordResetFallback(string $email): void
    {
        Log::warning('Lien de réinitialisation non envoyé par SMTP — consultez les logs ou corrigez MAIL_* dans .env.', [
            'email' => $email,
        ]);
    }
}
