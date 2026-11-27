<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Agent;
use App\Models\Company;
use App\Models\Professional;
use App\Models\ProfessionalDocument;
use App\Models\User;
use App\Models\UserKycVerification;
use App\Services\MobileOnboardingService;
use App\Services\UserNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminKycController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'waiting');

        $waitingLevel1 = $this->baseKycUsersQuery()
            ->whereNotIn('account_type', User::PARTNER_ACCOUNT_TYPES)
            ->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'submitted'))
            ->count();

        $waitingLevel2 = $this->baseKycUsersQuery()
            ->whereIn('account_type', User::PARTNER_ACCOUNT_TYPES)
            ->where('approval_status', 'pending')
            ->where(function ($q) {
                $q->where('registration_completed', true)
                    ->orWhereHas('kycVerification', fn ($k) => $k->whereIn('identity_status', ['submitted', 'verified']));
            })
            ->count();

        $waitingTotal = $waitingLevel1 + $waitingLevel2;

        $resubmissionCount = $this->baseKycUsersQuery()
            ->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'resubmission_needed'))
            ->count();

        $approvedWeekQuery = UserKycVerification::with('user')
            ->where('identity_status', 'verified')
            ->where('reviewed_at', '>=', now()->subDays(7))
            ->get();

        $approvedThisWeek = $approvedWeekQuery->count();
        $approvedWeekLevel2 = $approvedWeekQuery->filter(fn ($k) => $k->user && $k->user->requiresAdminApproval())->count();
        $approvedWeekLevel1 = max(0, $approvedThisWeek - $approvedWeekLevel2);

        $reviewedRecords = UserKycVerification::whereNotNull('reviewed_at')
            ->whereNotNull('completed_at')
            ->latest('reviewed_at')
            ->take(100)
            ->get(['completed_at', 'reviewed_at']);

        $avgDays = null;
        if ($reviewedRecords->isNotEmpty()) {
            $totalHours = $reviewedRecords->sum(fn ($k) => max(1, $k->completed_at->diffInHours($k->reviewed_at)));
            $avgDays = round(($totalHours / $reviewedRecords->count()) / 24, 1);
        }

        $query = $this->filteredKycQuery($request, $tab)
            ->with(['kycVerification.reviewer', 'professionalProfile', 'documents', 'company', 'agent'])
            ->latest('updated_at');

        $applicants = $query->paginate(15)->appends($request->query());

        $reviewers = User::where('account_type', 'staff')
            ->where('staff_status', '!=', 'suspended')
            ->orderBy('name')
            ->get(['id', 'name', 'staff_role']);

        return view('admin.kyc.index', [
            'tab' => $tab,
            'waitingTotal' => $waitingTotal,
            'waitingLevel1' => $waitingLevel1,
            'waitingLevel2' => $waitingLevel2,
            'resubmissionCount' => $resubmissionCount,
            'approvedThisWeek' => $approvedThisWeek,
            'approvedWeekLevel1' => $approvedWeekLevel1,
            'approvedWeekLevel2' => $approvedWeekLevel2,
            'avgDays' => $avgDays,
            'applicants' => $applicants,
            'reviewers' => $reviewers,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $tab = (string) $request->query('tab', 'waiting');
        $applicants = $this->filteredKycQuery($request, $tab)
            ->with(['kycVerification.reviewer', 'documents'])
            ->latest('updated_at')
            ->limit(2000)
            ->get();

        AdminAuditLog::record(
            $request->user(),
            'kyc',
            'kyc.export',
            "{$request->user()->name} exported {$applicants->count()} KYC records.",
            null,
            ['tab' => $tab],
            $request
        );

        return response()->streamDownload(function () use ($applicants) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Applicant ID', 'Full Name', 'Level', 'Account Type', 'Documents', 'Submitted', 'Reviewer', 'Status']);

            foreach ($applicants as $applicant) {
                $kyc = $applicant->kycVerification;
                $level = $applicant->requiresAdminApproval() ? 'Level 2' : 'Level 1';
                $docCount = $this->countUploadedDocs($applicant);
                $submittedAt = $kyc?->completed_at?->format('j M Y') ?? $applicant->updated_at?->format('j M Y') ?? '—';

                fputcsv($out, [
                    'USR-' . $applicant->id,
                    $this->safeCsvCell($applicant->name),
                    $level,
                    ucfirst(str_replace('-', ' ', $applicant->account_type)),
                    $docCount . ' uploaded',
                    $submittedAt,
                    $this->safeCsvCell($kyc?->reviewer?->name ?? 'Not assigned'),
                    $this->resolveStatusLabel($applicant),
                ]);
            }
            fclose($out);
        }, 'agent-kyc-queue-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function show(Request $request, User $user): View
    {
        $user->load([
            'kycVerification.reviewer',
            'professionalProfile.services',
            'documents',
            'agent',
            'company',
            'professional',
            'accountOfficer',
        ]);

        $documentItems = $this->buildDocumentList($user);
        $requestedDoc = (string) $request->query('doc', '');

        $activeDoc = collect($documentItems)->firstWhere('key', $requestedDoc) ?? ($documentItems[0] ?? null);

        $auditLogs = AdminAuditLog::with('actor')
            ->where('subject_type', 'User')
            ->where('subject_id', $user->id)
            ->where('area', 'kyc')
            ->latest()
            ->take(10)
            ->get();

        return view('admin.kyc.show', [
            'applicant' => $user,
            'kyc' => $user->kycVerification,
            'profile' => $user->professionalProfile,
            'documentItems' => $documentItems,
            'activeDoc' => $activeDoc,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function assignToMe(Request $request, User $user): RedirectResponse
    {
        $kyc = UserKycVerification::firstOrCreate(['user_id' => $user->id]);
        $kyc->forceFill(['reviewer_id' => $request->user()->id])->save();

        AdminAuditLog::record(
            $request->user(),
            'kyc',
            'kyc.assigned',
            "{$request->user()->name} assigned {$user->name}'s KYC review to themselves.",
            $user,
            [],
            $request
        );

        return back()->with('status', "Assigned {$user->name}'s KYC review to you.");
    }

    public function streamDocument(Request $request, User $user, string $docKey): BinaryFileResponse
    {
        $documentItems = collect($this->buildDocumentList($user));
        $doc = $documentItems->firstWhere('key', $docKey);

        if (!$doc || empty($doc['file_path'])) {
            abort(404, 'Document not found.');
        }

        $relativePath = ltrim((string) $doc['file_path'], '/');
        $storageRoot = realpath(Storage::disk('local')->path(''));
        $fullPath = realpath(Storage::disk('local')->path($relativePath));

        if (!$storageRoot || !$fullPath || !str_starts_with($fullPath, $storageRoot) || !is_file($fullPath)) {
            abort(404, 'Document file is unavailable.');
        }

        if ($request->boolean('download')) {
            return response()->download($fullPath, $doc['filename'] ?? basename($fullPath));
        }

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . addslashes((string) ($doc['filename'] ?? basename($fullPath))) . '"',
        ]);
    }

    public function submitDecision(
        Request $request,
        User $user,
        MobileOnboardingService $onboardingService,
        UserNotificationService $notifications
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,request_changes,reject'],
            'audit_note' => ['nullable', 'string', 'max:2000'],
            'checked_documents' => ['nullable', 'array'],
        ]);

        $decision = $validated['decision'];
        $auditNote = trim((string) ($validated['audit_note'] ?? ''));

        if (in_array($decision, ['request_changes', 'reject'], true) && $auditNote === '') {
            return back()
                ->withInput()
                ->withErrors(['audit_note' => 'Please enter a note explaining the requested changes or rejection reason.']);
        }

        $actor = $request->user();
        $kyc = UserKycVerification::firstOrCreate(['user_id' => $user->id]);

        if (!empty($validated['checked_documents']) && is_array($validated['checked_documents'])) {
            ProfessionalDocument::where('user_id', $user->id)
                ->whereIn('document_key', $validated['checked_documents'])
                ->update(['verification_status' => 'verified']);
        }

        if ($decision === 'approve') {
            DB::transaction(function () use ($actor, $user, $kyc, $auditNote, $onboardingService) {
                $kyc->forceFill([
                    'identity_status' => 'verified',
                    'reviewer_id' => $actor->id,
                    'reviewer_notes' => $auditNote !== '' ? $auditNote : 'Approved during KYC review.',
                    'resubmission_reason' => null,
                    'reviewed_at' => now(),
                ])->save();

                if ($user->requiresAdminApproval()) {
                    if ($user->registration_completed) {
                        $onboardingService->approveApplicant($actor, $user);
                    } else {
                        $user->forceFill([
                            'approval_status' => 'approved',
                            'approved_by' => $actor->id,
                            'approved_at' => now(),
                            'rejection_reason' => null,
                            'registration_step' => 'completed',
                            'current_sub_step' => null,
                            'registration_completed' => true,
                        ])->save();

                        Agent::where('user_id', $user->id)->update(['is_approved' => true, 'verification_status' => 'verified']);
                        Company::where('user_id', $user->id)->update(['is_approved' => true, 'verification_status' => 'verified']);
                        Professional::where('user_id', $user->id)->update(['is_approved' => true, 'verification_status' => 'verified']);
                        ProfessionalDocument::where('user_id', $user->id)->update(['verification_status' => 'verified']);
                    }
                }
            });

            $notifications->notify(
                $user,
                'kyc_approved',
                'Verification Approved',
                'Your identity and verification documents have been approved by AGENT compliance.',
                ['decision' => 'approve']
            );

            AdminAuditLog::record(
                $actor,
                'kyc',
                'kyc.approved',
                "{$actor->name} approved KYC verification for {$user->name}.",
                $user,
                ['note' => $auditNote],
                $request
            );

            return redirect()->route('admin.kyc.show', $user)->with('status', "{$user->name} has been approved.");
        }

        if ($decision === 'request_changes') {
            DB::transaction(function () use ($actor, $user, $kyc, $auditNote) {
                $kyc->forceFill([
                    'identity_status' => 'resubmission_needed',
                    'reviewer_id' => $actor->id,
                    'reviewer_notes' => $auditNote,
                    'resubmission_reason' => $auditNote,
                    'reviewed_at' => now(),
                ])->save();

                $user->forceFill([
                    'approval_status' => 'pending',
                    'rejection_reason' => $auditNote,
                    'registration_completed' => false,
                    'registration_step' => 'step_3_sub_step_1_government_id',
                    'current_sub_step' => 'sub_step_1_government_id',
                ])->save();
            });

            $notifications->notify(
                $user,
                'kyc_resubmission_needed',
                'KYC Resubmission Requested',
                "Compliance requested updated documents: {$auditNote}",
                ['decision' => 'request_changes', 'reason' => $auditNote]
            );

            AdminAuditLog::record(
                $actor,
                'kyc',
                'kyc.request_changes',
                "{$actor->name} requested KYC resubmission from {$user->name}.",
                $user,
                ['reason' => $auditNote],
                $request
            );

            return redirect()->route('admin.kyc.show', $user)->with('status', 'Resubmission request sent to applicant.');
        }

        // Reject
        DB::transaction(function () use ($actor, $user, $kyc, $auditNote, $onboardingService) {
            $kyc->forceFill([
                'identity_status' => 'rejected',
                'reviewer_id' => $actor->id,
                'reviewer_notes' => $auditNote,
                'resubmission_reason' => $auditNote,
                'reviewed_at' => now(),
            ])->save();

            if ($user->requiresAdminApproval()) {
                $onboardingService->rejectApplicant($actor, $user, $auditNote);
            } else {
                $user->forceFill([
                    'approval_status' => 'rejected',
                    'approved_by' => $actor->id,
                    'approved_at' => now(),
                    'rejection_reason' => $auditNote,
                ])->save();
            }
        });

        $notifications->notify(
            $user,
            'kyc_rejected',
            'Verification Not Approved',
            "Your verification could not be approved. Reason: {$auditNote}",
            ['decision' => 'reject', 'reason' => $auditNote]
        );

        AdminAuditLog::record(
            $actor,
            'kyc',
            'kyc.rejected',
            "{$actor->name} rejected KYC verification for {$user->name}.",
            $user,
            ['reason' => $auditNote],
            $request
        );

        return redirect()->route('admin.kyc.show', $user)->with('status', 'KYC application has been rejected.');
    }

    private function baseKycUsersQuery(): Builder
    {
        return User::query()
            ->whereNotIn('account_type', ['super-admin', 'staff'])
            ->where(function ($q) {
                $q->whereHas('kycVerification')
                    ->orWhereIn('account_type', User::PARTNER_ACCOUNT_TYPES);
            });
    }

    private function filteredKycQuery(Request $request, string $tab): Builder
    {
        $query = $this->baseKycUsersQuery();

        if ($tab === 'waiting') {
            $query->where(function ($q) {
                $q->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'submitted'))
                    ->orWhere(function ($sub) {
                        $sub->whereIn('account_type', User::PARTNER_ACCOUNT_TYPES)
                            ->where('approval_status', 'pending');
                    });
            });
        } elseif ($tab === 'level_1') {
            $query->whereNotIn('account_type', User::PARTNER_ACCOUNT_TYPES)
                ->whereHas('kycVerification', fn ($k) => $k->whereIn('identity_status', ['submitted', 'resubmission_needed']));
        } elseif ($tab === 'level_2') {
            $query->whereIn('account_type', User::PARTNER_ACCOUNT_TYPES)
                ->where('approval_status', 'pending');
        } elseif ($tab === 'resubmission') {
            $query->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'resubmission_needed'));
        } elseif ($tab === 'approved') {
            $query->whereHas('kycVerification', fn ($k) => $k->where('identity_status', 'verified'));
        } elseif ($tab === 'rejected') {
            $query->where(function ($q) {
                $q->where('approval_status', 'rejected')
                    ->orWhereHas('kycVerification', fn ($k) => $k->where('identity_status', 'rejected'));
            });
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $numericId = null;
            if (preg_match('/^USR-(\d+)$/i', $search, $m)) {
                $numericId = (int) $m[1];
            }
            $query->where(function ($q) use ($search, $numericId) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('kycVerification', fn ($k) => $k->where('id_number', 'like', "%{$search}%"));
                if ($numericId !== null) {
                    $q->orWhere('id', $numericId);
                }
            });
        }

        if ($accountType = $request->query('account_type')) {
            $query->where('account_type', $accountType);
        }

        if ($reviewerId = $request->query('reviewer_id')) {
            if ($reviewerId === 'unassigned') {
                $query->whereHas('kycVerification', fn ($k) => $k->whereNull('reviewer_id'));
            } else {
                $query->whereHas('kycVerification', fn ($k) => $k->where('reviewer_id', (int) $reviewerId));
            }
        }

        $submitted = (string) $request->query('submitted', 'all');
        if (in_array($submitted, ['7', '30'], true)) {
            $query->where('updated_at', '>=', now()->subDays((int) $submitted));
        }

        return $query;
    }

    private function buildDocumentList(User $user): array
    {
        $items = [];
        $kyc = $user->kycVerification;

        if ($kyc && $kyc->id_front_path) {
            $items[] = [
                'key' => 'id_front',
                'label' => 'Government ID — Front (' . strtoupper(str_replace('_', ' ', (string) $kyc->id_type)) . ')',
                'subtitle' => $kyc->id_number ? 'ID: ' . $kyc->id_number : 'Identity document',
                'file_path' => $kyc->id_front_path,
                'filename' => basename($kyc->id_front_path),
                'mime_type' => $this->guessMime($kyc->id_front_path),
                'status' => $kyc->identity_status === 'verified' ? 'checked' : 'to_check',
                'uploaded_at' => $kyc->government_id_completed_at ?? $kyc->updated_at,
                'level' => 'Level 1',
            ];
        }

        if ($kyc && $kyc->id_back_path) {
            $items[] = [
                'key' => 'id_back',
                'label' => 'Government ID — Back',
                'subtitle' => 'Reverse side of ID',
                'file_path' => $kyc->id_back_path,
                'filename' => basename($kyc->id_back_path),
                'mime_type' => $this->guessMime($kyc->id_back_path),
                'status' => $kyc->identity_status === 'verified' ? 'checked' : 'to_check',
                'uploaded_at' => $kyc->government_id_completed_at ?? $kyc->updated_at,
                'level' => 'Level 1',
            ];
        }

        if ($kyc && $kyc->proof_of_address_path) {
            $items[] = [
                'key' => 'proof_of_address',
                'label' => 'Proof of address (' . ucfirst(str_replace('_', ' ', (string) $kyc->proof_of_address_type)) . ')',
                'subtitle' => $kyc->bill_date ? 'Bill date: ' . $kyc->bill_date->format('j M Y') : 'Utility / statement',
                'file_path' => $kyc->proof_of_address_path,
                'filename' => basename($kyc->proof_of_address_path),
                'mime_type' => $this->guessMime($kyc->proof_of_address_path),
                'status' => $kyc->identity_status === 'verified' ? 'checked' : 'to_check',
                'uploaded_at' => $kyc->proof_of_address_completed_at ?? $kyc->updated_at,
                'level' => 'Level 1',
            ];
        }

        if ($kyc && $kyc->passport_photo_path) {
            $items[] = [
                'key' => 'passport_photo',
                'label' => 'Live selfie / Passport photo',
                'subtitle' => ucfirst(str_replace('_', ' ', (string) ($kyc->passport_capture_source ?? 'camera'))),
                'file_path' => $kyc->passport_photo_path,
                'filename' => basename($kyc->passport_photo_path),
                'mime_type' => $this->guessMime($kyc->passport_photo_path),
                'status' => $kyc->identity_status === 'verified' ? 'checked' : 'to_check',
                'uploaded_at' => $kyc->passport_photo_completed_at ?? $kyc->updated_at,
                'level' => 'Level 1',
            ];
        }

        foreach ($user->documents as $doc) {
            $items[] = [
                'key' => $doc->document_key,
                'label' => $doc->document_label,
                'subtitle' => ucfirst((string) $doc->entity_type) . ' credential',
                'file_path' => $doc->file_path,
                'filename' => $doc->original_filename ?: basename((string) $doc->file_path),
                'mime_type' => $doc->mime_type ?: $this->guessMime((string) $doc->file_path),
                'file_size' => $doc->file_size,
                'status' => $doc->verification_status === 'verified' ? 'checked' : 'to_check',
                'uploaded_at' => $doc->updated_at,
                'level' => 'Level 2',
            ];
        }

        return $items;
    }

    private function countUploadedDocs(User $user): int
    {
        $kyc = $user->kycVerification;
        $count = 0;
        if ($kyc) {
            foreach (['id_front_path', 'id_back_path', 'proof_of_address_path', 'passport_photo_path'] as $col) {
                if (!empty($kyc->{$col})) {
                    $count++;
                }
            }
        }

        return $count + $user->documents->count();
    }

    private function resolveStatusLabel(User $user): string
    {
        $kycStatus = $user->kycVerification?->identity_status;
        if ($kycStatus === 'resubmission_needed') {
            return 'Resubmission requested';
        }
        if ($user->approval_status === 'rejected' || $kycStatus === 'rejected') {
            return 'Rejected';
        }
        if ($kycStatus === 'verified' && (!$user->requiresAdminApproval() || $user->approval_status === 'approved')) {
            return 'Approved';
        }
        if ($user->kycVerification?->reviewer_id) {
            return 'In review';
        }

        return 'Waiting';
    }

    private function guessMime(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }

    private function safeCsvCell(?string $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $text;
        }

        return $text;
    }
}
