<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Property;
use App\Models\PropertyRequest;
use App\Models\User;
use App\Models\UserKycVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $viewer = $request->user();
        $firstName = explode(' ', trim((string) $viewer->name))[0] ?? 'Admin';
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        $marketplaceUsers = User::whereNotIn('account_type', ['super-admin', 'staff']);
        $totalUsers = (clone $marketplaceUsers)->count();
        $usersThisWeek = (clone $marketplaceUsers)->where('created_at', '>=', now()->subDays(7))->count();

        $liveListings = Property::visibleInMarketplace()->count();
        $approvedThisWeek = Property::where('approval_status', 'approved')
            ->where('approved_at', '>=', now()->subDays(7))
            ->count();

        $listingsInReview = Property::where('approval_status', 'pending')->count();
        $awaitingMarketerCount = Property::where('approval_status', 'pending')->whereNotNull('account_officer_id')->count();

        $openRequests = PropertyRequest::whereIn('status', ['pending', 'in_review', 'contacted'])->count();

        $waitingKycCount = UserKycVerification::whereIn('identity_status', ['submitted', 'resubmission_needed'])->count()
            + User::whereIn('account_type', User::PARTNER_ACCOUNT_TYPES)
                ->where('approval_status', 'pending')
                ->whereDoesntHave('kycVerification')
                ->count();

        $unassignedUsers = (clone $marketplaceUsers)->whereNull('account_officer_id')->count();

        $portfolioValue = (int) Property::visibleInMarketplace()->sum('price');
        $platformFeeRevenue = (int) Property::visibleInMarketplace()->sum('platform_fee_amount');

        // Listings by stage
        $stageSubmitted = Property::where('approval_status', 'pending')->where('inspection_status', 'pending')->count();
        $stageInspection = Property::where('approval_status', 'pending')->where('inspection_status', '!=', 'pending')->count();
        $stageChangesRequired = Property::where('approval_status', 'rejected')->count();
        $stagePaused = Property::where('is_paused', true)->count();
        $stageTotal = max(1, $stageSubmitted + $stageInspection + $stageChangesRequired + $stagePaused + $liveListings);

        $listingStages = [
            ['label' => 'Submitted', 'count' => $stageSubmitted, 'pct' => round(($stageSubmitted / $stageTotal) * 100)],
            ['label' => 'Inspection & valuation', 'count' => $stageInspection, 'pct' => round(($stageInspection / $stageTotal) * 100)],
            ['label' => 'Changes required', 'count' => $stageChangesRequired, 'pct' => round(($stageChangesRequired / $stageTotal) * 100)],
            ['label' => 'Paused', 'count' => $stagePaused, 'pct' => round(($stagePaused / $stageTotal) * 100)],
            ['label' => 'Live', 'count' => $liveListings, 'pct' => round(($liveListings / $stageTotal) * 100)],
        ];

        // Needs attention feed
        $attentionItems = $this->buildAttentionItems($viewer);

        // Marketer workload
        $marketers = User::where('account_type', 'staff')
            ->where(function ($q) {
                $q->where('staff_role', 'marketer')
                    ->orWhereHas('adminRole', fn ($rq) => $rq->where('slug', 'marketer'));
            })
            ->where('staff_status', '!=', 'suspended')
            ->orderBy('name')
            ->take(6)
            ->get()
            ->map(function (User $staff) {
                $clients = User::where('account_officer_id', $staff->id)->count();
                $properties = Property::where('account_officer_id', $staff->id)->count();
                $openReqs = PropertyRequest::where('account_officer_id', $staff->id)
                    ->whereIn('status', ['pending', 'in_review'])
                    ->count();
                $capacity = min(100, (int) round(($clients / 25) * 100));

                return [
                    'staff' => $staff,
                    'clients' => $clients,
                    'properties' => $properties,
                    'open_requests' => $openReqs,
                    'capacity' => $capacity,
                ];
            });

        $recentActivity = AdminAuditLog::with('actor')
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'greeting' => $greeting,
            'firstName' => $firstName,
            'waitingKycCount' => $waitingKycCount,
            'listingsInReview' => $listingsInReview,
            'openRequests' => $openRequests,
            'totalUsers' => $totalUsers,
            'usersThisWeek' => $usersThisWeek,
            'liveListings' => $liveListings,
            'approvedThisWeek' => $approvedThisWeek,
            'awaitingMarketerCount' => $awaitingMarketerCount,
            'portfolioValue' => $portfolioValue,
            'platformFeeRevenue' => $platformFeeRevenue,
            'unassignedUsers' => $unassignedUsers,
            'attentionItems' => $attentionItems,
            'listingStages' => $listingStages,
            'marketers' => $marketers,
            'recentActivity' => $recentActivity,
        ]);
    }

    public function downloadReport(Request $request): StreamedResponse
    {
        AdminAuditLog::record(
            $request->user(),
            'overview',
            'overview.export',
            "{$request->user()->name} exported the platform overview report.",
            null,
            [],
            $request
        );

        $rows = [
            ['Metric', 'Value', 'Generated At'],
            ['Total Marketplace Users', (string) User::whereNotIn('account_type', ['super-admin', 'staff'])->count(), now()->toDateTimeString()],
            ['Live Properties', (string) Property::visibleInMarketplace()->count(), now()->toDateTimeString()],
            ['Properties Pending Review', (string) Property::where('approval_status', 'pending')->count(), now()->toDateTimeString()],
            ['Open Property Requests', (string) PropertyRequest::whereIn('status', ['pending', 'in_review', 'contacted'])->count(), now()->toDateTimeString()],
            ['KYC Submissions Pending', (string) UserKycVerification::where('identity_status', 'submitted')->count(), now()->toDateTimeString()],
            ['Active Staff Accounts', (string) User::where('account_type', 'staff')->where('staff_status', 'active')->count(), now()->toDateTimeString()],
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'agent-overview-report-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildAttentionItems(User $viewer): Collection
    {
        $items = collect();

        if ($viewer->hasAdminPermission('kyc', 'view')) {
            $pendingKyc = UserKycVerification::with('user')
                ->whereIn('identity_status', ['submitted', 'resubmission_needed'])
                ->latest('updated_at')
                ->take(3)
                ->get();

            foreach ($pendingKyc as $kyc) {
                if (!$kyc->user) {
                    continue;
                }
                $items->push([
                    'title' => ($kyc->user->isProfessionalAccount() ? 'KYC Level 2 · ' : 'KYC Level 1 · ') . $kyc->user->name,
                    'subtitle' => ucfirst(str_replace('-', ' ', $kyc->user->account_type)) . ' verification',
                    'area' => trim(($kyc->user->lga ?: '') . ', ' . ($kyc->user->state ?: 'Nigeria'), ', '),
                    'waiting' => $kyc->updated_at ? $kyc->updated_at->diffForHumans(null, true) : 'Recently',
                    'status_label' => $kyc->reviewer_id ? 'In review' : 'Waiting',
                    'status_class' => $kyc->reviewer_id ? 'badge-soft-primary' : 'badge-soft-warning',
                    'action_label' => 'Review',
                    'action_url' => route('admin.kyc.show', $kyc->user),
                ]);
            }
        }

        if ($viewer->hasAdminPermission('properties', 'view')) {
            $pendingProperties = Property::with('owner')
                ->where('approval_status', 'pending')
                ->oldest()
                ->take(3)
                ->get();

            foreach ($pendingProperties as $property) {
                $items->push([
                    'title' => 'Listing decision · ' . $property->title,
                    'subtitle' => $property->ref_code . ' · ' . ($property->owner?->name ?? 'Owner'),
                    'area' => trim(($property->city ?: '') . ', ' . ($property->state ?: ''), ', '),
                    'waiting' => $property->created_at ? $property->created_at->diffForHumans(null, true) : 'Recently',
                    'status_label' => $property->created_at && $property->created_at->lt(now()->subDays(3)) ? 'Overdue' : 'Awaiting check',
                    'status_class' => $property->created_at && $property->created_at->lt(now()->subDays(3)) ? 'badge-soft-danger' : 'badge-soft-warning',
                    'action_label' => 'Open',
                    'action_url' => route('admin.properties.index', ['status' => 'pending', 'search' => $property->ref_code]),
                ]);
            }
        }

        if ($viewer->hasAdminPermission('requests', 'view')) {
            $pendingReqs = PropertyRequest::with('property')
                ->where('status', 'pending')
                ->latest()
                ->take(2)
                ->get();

            foreach ($pendingReqs as $req) {
                $items->push([
                    'title' => 'Property request · ' . $req->reference,
                    'subtitle' => $req->full_name . ' · ' . ucfirst($req->request_type),
                    'area' => $req->property?->state ?? 'Marketplace',
                    'waiting' => $req->created_at ? $req->created_at->diffForHumans(null, true) : 'Recently',
                    'status_label' => 'Pending',
                    'status_class' => 'badge-soft-warning',
                    'action_label' => 'Open',
                    'action_url' => route('admin.requests.index', ['search' => $req->reference]),
                ]);
            }
        }

        return $items->take(6);
    }
}
