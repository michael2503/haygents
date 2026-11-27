<?php

namespace App\Services;

use App\Mail\VerificationEmail;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;
use Illuminate\Support\Str;

class VerificationCodeService
{
    private const EXPIRY_MINUTES = 120;
    private const MAX_ATTEMPTS = 5;

    public function sendEmailCode(User $user, string $type)
    {

        $title = 'Login Two-Factor Verification Code';
        $purpose = 'two_factor_login';
        if($type == 'verification'){
            $purpose = 'registration';
            $title = 'Email Verification';
        }
        if($type == 'two_factor_toggle'){
            if($user->two_factor_enabled){
                $title = 'HAYGENTS Disable Two-Factor Authentication OTP';
                $purpose = 'two_factor_toggle';
                $type = 'two_factor_disable';
            } else {
                $title = 'HAYGENTS Enable Two-Factor Authentication OTP';
                $purpose = 'two_factor_toggle';
                $type = 'two_factor_enabled';
            }
        }

        $challengeToken = null;
        if($purpose == 'two_factor_login'){
            $challengeToken = Str::random(64);
        }
        $code = $this->issueCode($user, 'email', $user->email, $purpose, $challengeToken);

        // try {
            $mailData = [
                "name" => $user->name,
                "code" => $code,
                'type' => $type,
                'title' => $title,
                'exp' => self::EXPIRY_MINUTES
            ];
            Mail::to($user->email)->send(new VerificationEmail($mailData));

        // } catch (Throwable $e) {
        //     Log::warning('Unable to dispatch verification email via mailer.', [
        //         'user_id' => $user->id,
        //         'error' => $e->getMessage(),
        //     ]);
        // }
        return $challengeToken;
    }

    public function enableDisableTwoFa(User $user, $purpose): void
    {
        $code = $this->issueCode($user, 'email', $user->email);

        try {
            $mailData = [
                "code" => $code,
                "action" => $purpose,
                'exp' => self::EXPIRY_MINUTES
            ];
            Mail::to($user->email)->send(new VerificationEmail($mailData));

        } catch (Throwable $e) {
            Log::warning('Unable to dispatch verification email via mailer.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function verifyChallengeTokenCode(string $challengeToken, string $plainCode): User
    {
        $hashedToken = hash('sha256', trim($challengeToken));

        $record = VerificationCode::with('user')
            ->where('channel', 'email')
            ->where('purpose', 'two_factor_login')
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        $this->validateRecord($record, 'email', $plainCode);

        if (!$record?->user) {
            throw ValidationException::withMessages([
                'challenge_token' => ['The two-factor login session is invalid. Please log in again.'],
            ]);
        }

        return $record->user;
    }

    public function sendPhoneCode(User $user): void
    {
        $target = trim(($user->dial_code ?? '') . ' ' . ($user->phone ?? ''));
        $code = $this->issueCode($user, 'phone', $target);

        // Hook SMS gateway provider here (e.g., Termii, Twilio, Africa's Talking).
        Log::info('SMS verification code queued for dispatch.', [
            'user_id' => $user->id,
            'channel' => 'phone',
            'target_masked' => $this->maskTarget($target),
        ]);
    }

    public function verifyCode(User $user, string $channel, string $plainCode, string $purpose = 'registration'): bool
    {
        $record = VerificationCode::where('user_id', $user->id)
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (!$record) {
            throw ValidationException::withMessages([
                'code' => ["No active {$channel} verification code was found. Please request a new code."],
            ]);
        }

        if ($record->expires_at < now()) {
            throw ValidationException::withMessages([
                'code' => ["This {$channel} verification code has expired. Please request a new code."],
            ]);
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'code' => ["Too many invalid attempts. Please request a new {$channel} verification code."],
            ]);
        }

        if (!Hash::check(trim($plainCode), $record->code_hash)) {
            $record->increment('attempts');

            throw ValidationException::withMessages([
                'code' => ["The {$channel} verification code is incorrect."],
            ]);
        }

        $record->forceFill(['verified_at' => now()])->save();

        return true;
    }

    private function issueCode(User $user, string $channel, string $target, string $purpose = 'registration', ?string $plainChallengeToken = null): string
    {
        VerificationCode::where('user_id', $user->id)
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        // $code = 558855;
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        VerificationCode::create([
            'user_id' => $user->id,
            'channel' => $channel,
            'purpose' => $purpose,
            'target' => $target,
            'challenge_token' => $plainChallengeToken ? hash('sha256', $plainChallengeToken) : null,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ]);

        return $code;
    }

    private function validateRecord(?VerificationCode $record, string $channel, string $plainCode): bool
    {
        if (!$record) {
            throw ValidationException::withMessages([
                'code' => ["No active {$channel} verification code was found. Please request a new code."],
            ]);
        }

        if ($record->expires_at < now()) {
            throw ValidationException::withMessages([
                'code' => ["This {$channel} verification code has expired. Please request a new code."],
            ]);
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'code' => ["Too many invalid attempts. Please request a new {$channel} verification code."],
            ]);
        }

        if (!Hash::check(trim($plainCode), $record->code_hash)) {
            $record->increment('attempts');

            throw ValidationException::withMessages([
                'code' => ["The {$channel} verification code is incorrect."],
            ]);
        }

        $record->forceFill(['verified_at' => now()])->save();

        return true;
    }

    private function maskTarget(string $target): string
    {
        $len = strlen($target);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($target, 0, 3) . str_repeat('*', max(1, $len - 6)) . substr($target, -3);
    }
}
