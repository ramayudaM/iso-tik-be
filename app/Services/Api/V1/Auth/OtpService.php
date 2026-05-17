<?php

namespace App\Services\Api\V1\Auth;

use App\Models\Auth\OtpCode;
use App\Models\System\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OtpService
{
    public const PURPOSE_LOGIN = 'login';

    public const CHANNEL_EMAIL = 'email';

    public const EXPIRES_IN_SECONDS = 300;

    public const MAX_ATTEMPTS = 5;

    public function isLoginOtpEnabled(): bool
    {
        $setting = Setting::query()->where('key', 'security.login_otp.enabled')->first();

        if (! $setting) {
            return false;
        }

        return $this->toBool($setting->value, false);
    }

    public function issue(User $user, Request $request): array
    {
        OtpCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', self::PURPOSE_LOGIN)
            ->where('channel', self::CHANNEL_EMAIL)
            ->whereNull('consumed_at')
            ->update([
                'consumed_at' => now(),
                'updated_at' => now(),
            ]);

        $plainOtp = (string) random_int(100000, 999999);
        $sentTo = $this->resolveSentTo($user);
        $expiresAt = now()->addSeconds(self::EXPIRES_IN_SECONDS);

        OtpCode::create([
            'user_id' => $user->id,
            'purpose' => self::PURPOSE_LOGIN,
            'channel' => self::CHANNEL_EMAIL,
            'sent_to' => $sentTo,
            'code_hash' => Hash::make($plainOtp),
            'attempts' => 0,
            'max_attempts' => self::MAX_ATTEMPTS,
            'expires_at' => $expiresAt,
        ]);

        $mailSent = $this->sendLoginOtp($sentTo, $plainOtp, $expiresAt);

        return [
            'plain_otp' => $plainOtp,
            'sent_to' => $this->maskEmail($sentTo),
            'expires_at' => $expiresAt,
            'expires_in' => self::EXPIRES_IN_SECONDS,
            'max_attempts' => self::MAX_ATTEMPTS,
            'mail_sent' => $mailSent,
        ];
    }

    public function validate(User $user, string $otp): array
    {
        $normalizedOtp = preg_replace('/\D/', '', $otp);

        if (strlen((string) $normalizedOtp) !== 6) {
            return ['valid' => false, 'message' => 'Invalid OTP', 'status' => 422];
        }

        $record = OtpCode::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('purpose', self::PURPOSE_LOGIN)
            ->where('channel', self::CHANNEL_EMAIL)
            ->orderByDesc('created_at')
            ->first();

        if (! $record) {
            return ['valid' => false, 'message' => 'Invalid OTP', 'status' => 422];
        }

        if ($record->attempts >= $record->max_attempts) {
            return ['valid' => false, 'message' => 'OTP attempts exceeded', 'status' => 429];
        }

        if (! Hash::check((string) $normalizedOtp, $record->code_hash)) {
            $record->increment('attempts');

            return [
                'valid' => false,
                'message' => 'Invalid OTP',
                'status' => 422,
                'otp_attempts_remaining' => max(0, $record->max_attempts - ($record->attempts + 1)),
                'otp_max_attempts' => $record->max_attempts,
            ];
        }

        $record->forceFill([
            'consumed_at' => now(),
        ])->save();

        return ['valid' => true];
    }

    public function otpRequiredPayload(User $user, string $identifier, array $otpData = []): array
    {
        $payload = [
            'otp_required' => true,
            'requires_otp' => true,
            'step' => 'otp',
            'login' => $identifier,
            'username' => $identifier,
            'otp_channel' => self::CHANNEL_EMAIL,
            'otp_sent_to' => $otpData['sent_to'] ?? $this->maskEmail($this->resolveSentTo($user)),
            'otp_attempts_remaining' => self::MAX_ATTEMPTS,
            'otp_max_attempts' => self::MAX_ATTEMPTS,
            'expires_in' => $otpData['expires_in'] ?? self::EXPIRES_IN_SECONDS,
        ];

        if (app()->environment('local') && isset($otpData['plain_otp'])) {
            $payload['dev_otp'] = $otpData['plain_otp'];
            $payload['otp_debug_code'] = $otpData['plain_otp'];
        }

        return $payload;
    }

    private function resolveSentTo(User $user): ?string
    {
        $user->loadMissing('contact');

        return $user->contact?->email_institutional
            ?: $user->contact?->email_personal
            ?: $user->email;
    }

    private function maskEmail(?string $email): ?string
    {
        if (! $email || ! str_contains($email, '@')) {
            return $email;
        }

        return preg_replace('/(^.).+(@.+$)/', '$1***$2', $email);
    }

    private function sendLoginOtp(?string $sentTo, string $plainOtp, mixed $expiresAt): bool
    {
        if (! $sentTo) {
            Log::warning('Login OTP was issued without a destination email.');

            return false;
        }

        try {
            Mail::raw(
                "Kode OTP login ISO TIK Anda adalah {$plainOtp}.\n\nKode ini berlaku selama 5 menit. Abaikan email ini jika Anda tidak mencoba login.",
                function ($message) use ($sentTo): void {
                    $message->to($sentTo)->subject('Kode OTP Login ISO TIK');
                }
            );

            return true;
        } catch (Throwable $exception) {
            Log::error('Failed to send login OTP email.', [
                'sent_to' => $sentTo,
                'expires_at' => $expiresAt,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function toBool(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_array($value) && array_key_exists('enabled', $value)) {
            return $this->toBool($value['enabled'], $default);
        }

        if (is_numeric($value)) {
            return (int) $value !== 0;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'yes', 'on', 'enabled'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off', 'disabled', ''], true)) {
                return false;
            }
        }

        return $default;
    }
}
