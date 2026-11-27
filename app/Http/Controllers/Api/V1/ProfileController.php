<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\UserOnboardingResource;
use App\Models\Agent;
use App\Models\Company;
use App\Models\Professional;
use App\Models\ProfessionalProfile;
use App\Services\Base64FileService;
use App\Services\UserNotificationService;
use App\Services\VerificationCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function __construct(
        private readonly Base64FileService $base64FileService,
        private readonly VerificationCodeService $verificationCodeService,
        private readonly UserNotificationService $notificationService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'accountOfficer',
            'kycVerification',
            'professionalProfile.services',
            'documents',
        ]);

        return response()->json([
            'success' => true,
            'data' => new UserOnboardingResource($user),
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $emailChanged = array_key_exists('email', $validated)
            && strtolower(trim($validated['email'])) !== strtolower((string) $user->email);

        $phoneChanged = (array_key_exists('phone', $validated) && trim($validated['phone']) !== (string) $user->phone)
            || (array_key_exists('dial_code', $validated) && trim($validated['dial_code']) !== (string) $user->dial_code);

        $avatarPath = $user->avatar_path;
        $avatarUpdated = false;
        if (!empty($validated['profile_photo'])) {
            $stored = $this->base64FileService->store(
                $validated['profile_photo'],
                "avatars/users/{$user->id}",
                'public',
                $avatarPath,
                Base64FileService::IMAGE_MIMES,
                5242880,
                'profile_photo'
            );
            $avatarPath = $stored['path'];
            $avatarUpdated = true;
        }

        DB::transaction(function () use ($user, $validated, $emailChanged, $phoneChanged, $avatarPath, $avatarUpdated) {
            $updates = [
                'avatar_path' => $avatarPath,
            ];

            if (array_key_exists('full_name', $validated)) {
                $updates['name'] = trim($validated['full_name']);
            }
            if (array_key_exists('email', $validated)) {
                $updates['email'] = strtolower(trim($validated['email']));
            }
            if (array_key_exists('dial_code', $validated)) {
                $updates['dial_code'] = trim($validated['dial_code']);
            }
            if (array_key_exists('phone', $validated)) {
                $updates['phone'] = trim($validated['phone']);
            }
            if (array_key_exists('country', $validated)) {
                $updates['country'] = trim($validated['country']);
            }
            if (array_key_exists('state', $validated)) {
                $updates['state'] = trim($validated['state']);
            }
            if (array_key_exists('lga', $validated)) {
                $updates['lga'] = trim($validated['lga']);
            }

            if ($emailChanged) {
                $updates['email_verified_at'] = null;
            }
            if ($phoneChanged) {
                $updates['phone_verified_at'] = null;
            }

            $user->forceFill($updates)->save();

            // Sync public directory records when present
            if ($user->account_type === 'agent') {
                $agentUpdates = array_filter([
                    'name' => $validated['display_name'] ?? $updates['name'] ?? null,
                    'city' => $validated['main_area'] ?? $updates['lga'] ?? null,
                    'state' => $updates['state'] ?? null,
                    'description' => isset($validated['bio']) ? trim($validated['bio']) : null,
                    'years_exp' => isset($validated['years_exp']) ? (int) $validated['years_exp'] : null,
                    'phone' => trim(($user->dial_code ?? '') . ' ' . ($user->phone ?? '')),
                    'email' => $user->email,
                    'avatar_path' => $avatarUpdated ? $avatarPath : null,
                ], fn ($v) => $v !== null);

                if (!empty($agentUpdates)) {
                    Agent::where('user_id', $user->id)->update($agentUpdates);
                }
            } elseif ($user->account_type === 'company') {
                $companyUpdates = array_filter([
                    'name' => $validated['display_name'] ?? $updates['name'] ?? null,
                    'city' => $validated['main_area'] ?? $updates['lga'] ?? null,
                    'state' => $updates['state'] ?? null,
                    'description' => isset($validated['bio']) ? trim($validated['bio']) : null,
                    'logo_path' => $avatarUpdated ? $avatarPath : null,
                ], fn ($v) => $v !== null);

                if (!empty($companyUpdates)) {
                    Company::where('user_id', $user->id)->update($companyUpdates);
                }
            } elseif ($user->isProfessionalAccount()) {
                $profProfileUpdates = array_filter([
                    'display_name' => isset($validated['display_name']) ? trim($validated['display_name']) : null,
                    'main_area' => isset($validated['main_area']) ? trim($validated['main_area']) : null,
                    'bio' => isset($validated['bio']) ? trim($validated['bio']) : null,
                    'years_exp' => isset($validated['years_exp']) ? (int) $validated['years_exp'] : null,
                    'profile_photo_path' => $avatarUpdated ? $avatarPath : null,
                ], fn ($v) => $v !== null);

                if (!empty($profProfileUpdates)) {
                    ProfessionalProfile::where('user_id', $user->id)->update($profProfileUpdates);
                }

                $profDirectoryUpdates = array_filter([
                    'name' => $validated['display_name'] ?? $updates['name'] ?? null,
                    'city' => $validated['main_area'] ?? $updates['lga'] ?? null,
                    'state' => $updates['state'] ?? null,
                    'description' => isset($validated['bio']) ? trim($validated['bio']) : null,
                    'years_exp' => isset($validated['years_exp']) ? (int) $validated['years_exp'] : null,
                    'avatar_path' => $avatarUpdated && $avatarPath ? 'storage/' . $avatarPath : null,
                ], fn ($v) => $v !== null);

                if (!empty($profDirectoryUpdates)) {
                    Professional::where('user_id', $user->id)->update($profDirectoryUpdates);
                }
            }
        });

        $freshUser = $user->fresh([
            'accountOfficer',
            'kycVerification',
            'professionalProfile.services',
            'documents',
        ]);

        if ($emailChanged) {
            $this->verificationCodeService->sendEmailCode($freshUser);
        }

        if ($phoneChanged) {
            $this->verificationCodeService->sendPhoneCode($freshUser);
        }

        $this->notificationService->notify(
            $freshUser,
            'profile_updated',
            'Profile Updated',
            'Your HAYGENTS profile information has been updated successfully.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => [
                'email_verification_required' => $emailChanged,
                'phone_verification_required' => $phoneChanged,
                'user' => new UserOnboardingResource($freshUser),
            ],
        ]);
    }
}
