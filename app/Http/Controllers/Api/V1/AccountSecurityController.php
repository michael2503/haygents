<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\VerifyOtpRequest;
use App\Http\Resources\UserOnboardingResource;
use App\Models\ApiToken;
use App\Services\UserNotificationService;
use App\Services\VerificationCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountSecurityController extends Controller
{
    public function __construct(
        private readonly VerificationCodeService $verificationCodeService,
        private readonly UserNotificationService $notificationService,
    ) {
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Your current password is incorrect.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        // Revoke all other active API tokens for this user while preserving the current session
        $currentToken = $request->attributes->get('current_api_token');
        if ($currentToken) {
            ApiToken::where('user_id', $user->id)
                ->where('id', '!=', $currentToken->id)
                ->delete();
        }

        $this->notificationService->notify(
            $user,
            'password_changed',
            'Password Updated',
            'Your account password was changed successfully. If this was not you, please reset your password immediately.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ]);
    }

    public function twoFactorStatus(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'two_factor_enabled' => (bool) $user->two_factor_enabled,
                'two_factor_enabled_at' => $user->two_factor_enabled_at,
                'email' => $user->email,
            ],
        ]);
    }

    public function sendTwoFactorOtp(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->verificationCodeService->sendEmailCode($user, 'two_factor_toggle');

        $pendingAction = $user->two_factor_enabled ? 'disable' : 'enable';

        return response()->json([
            'success' => true,
            'message' => $pendingAction === 'enable'
                ? 'A 6-digit OTP has been sent to your email to enable Two-Factor Authentication.'
                : 'A 6-digit OTP has been sent to your email to disable Two-Factor Authentication.',
            'data' => [
                'two_factor_enabled' => (bool) $user->two_factor_enabled,
                'pending_action' => $pendingAction,
                'email' => $user->email,
            ],
        ]);
    }

    public function verifyTwoFactorOtp(VerifyOtpRequest $request): JsonResponse
    {
        $user = $request->user();
        $code = $request->validated('code');

        $this->verificationCodeService->verifyCode($user, 'email', $code, 'two_factor_toggle');

        $wasEnabled = (bool) $user->two_factor_enabled;
        $nowEnabled = !$wasEnabled;

        $user->forceFill([
            'two_factor_enabled' => $nowEnabled,
            'two_factor_enabled_at' => $nowEnabled ? now() : null,
        ])->save();

        if ($nowEnabled) {
            $this->notificationService->notify(
                $user,
                'two_factor_enabled',
                'Two-Factor Authentication Enabled',
                'Two-Factor Authentication (2FA) via email OTP has been enabled on your HAYGENTS account.',
                ['two_factor_enabled' => true]
            );
        } else {
            $this->notificationService->notify(
                $user,
                'two_factor_disabled',
                'Two-Factor Authentication Disabled',
                'Two-Factor Authentication (2FA) has been disabled on your HAYGENTS account.',
                ['two_factor_enabled' => false]
            );
        }

        $freshUser = $user->fresh([
            'accountOfficer',
            'kycVerification',
            'professionalProfile.services',
            'documents',
        ]);

        return response()->json([
            'success' => true,
            'message' => $nowEnabled
                ? 'Two-Factor Authentication enabled successfully.'
                : 'Two-Factor Authentication has been cancelled and disabled.',
            'data' => [
                'two_factor_enabled' => $nowEnabled,
                'two_factor_enabled_at' => $freshUser->two_factor_enabled_at,
                'user' => new UserOnboardingResource($freshUser),
            ],
        ]);
    }
}
