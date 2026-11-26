<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReferralResource;
use App\Models\ReferralCommission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $query = User::query()
            ->where('referred_by_id', $user->id)
            ->with('referralCommission');

        if ($accountType = $request->query('account_type')) {
            $query->where('account_type', strtolower(trim((string) $accountType)));
        }

        if ($status = $request->query('status')) {
            $normalizedStatus = strtolower(trim((string) $status));
            $query->whereHas('referralCommission', fn ($q) => $q->where('status', $normalizedStatus));
        }

        if ($search = $request->query('search')) {
            $term = '%' . trim((string) $search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        $referrals = $query->latest()->paginate($perPage);

        $totalReferrals = User::where('referred_by_id', $user->id)->count();
        $completedReferrals = User::where('referred_by_id', $user->id)
            ->where('registration_completed', true)
            ->count();

        $commissionStats = ReferralCommission::where('referrer_user_id', $user->id)
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(commission_amount), 0) as total_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $pendingAmount = (int) ($commissionStats->get('pending')->total_amount ?? 0);
        $earnedAmount = (int) ($commissionStats->get('earned')->total_amount ?? 0);
        $paidAmount = (int) ($commissionStats->get('paid')->total_amount ?? 0);

        return response()->json([
            'success' => true,
            'data' => [
                'referral_code' => $user->referral_code,
                'summary' => [
                    'total_referrals' => $totalReferrals,
                    'completed_referrals' => $completedReferrals,
                    'pending_referrals' => max(0, $totalReferrals - $completedReferrals),
                    'commissions' => [
                        'pending_amount' => $pendingAmount,
                        'earned_amount' => $earnedAmount,
                        'paid_amount' => $paidAmount,
                        'total_amount' => $pendingAmount + $earnedAmount + $paidAmount,
                    ],
                ],
                'referrals' => ReferralResource::collection($referrals),
            ],
            'meta' => [
                'current_page' => $referrals->currentPage(),
                'last_page' => $referrals->lastPage(),
                'per_page' => $referrals->perPage(),
                'total' => $referrals->total(),
            ],
        ]);
    }
}
