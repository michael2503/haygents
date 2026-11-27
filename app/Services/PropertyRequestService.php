<?php

namespace App\Services;

use App\Mail\PropertyRequestEmail;
use App\Models\Property;
use App\Models\PropertyRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class PropertyRequestService
{
    public function __construct(private readonly UserNotificationService $notificationService)
    {
    }

    public function submit(Property $property, array $data, ?User $requester = null): PropertyRequest
    {
        $property->loadMissing(['owner', 'accountOfficer']);

        // Resolve the Account Officer of the user that posted the property first, then property fallback
        $accountOfficerId = $property->owner?->account_officer_id
            ?? $property->account_officer_id
            ?? $this->resolveFallbackStaffId();

        $fullName = trim((string) ($data['full_name'] ?? $requester?->name ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? $requester?->email ?? '')));
        $phone = trim((string) ($data['phone'] ?? ($requester ? trim(($requester->dial_code ?? '') . ' ' . ($requester->phone ?? '')) : '')));

        $propertyRequest = DB::transaction(function () use (
            $property,
            $requester,
            $accountOfficerId,
            $data,
            $fullName,
            $email,
            $phone
        ) {
            return PropertyRequest::create([
                'reference' => $this->generateReference(),
                'property_id' => $property->id,
                'requester_id' => $requester?->id,
                'property_owner_id' => $property->user_id,
                'account_officer_id' => $accountOfficerId,
                'request_type' => $data['request_type'] ?? 'inquiry',
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'preferred_date' => !empty($data['preferred_date']) ? Carbon::parse($data['preferred_date'])->toDateString() : null,
                'offer_amount' => isset($data['offer_amount']) ? (int) $data['offer_amount'] : null,
                'message' => trim($data['message']),
                'status' => 'pending',
            ]);
        });

        $propertyRequest->load(['property.category', 'requester', 'propertyOwner', 'accountOfficer']);

        $payloadData = [
            'property_request_id' => $propertyRequest->id,
            'reference' => $propertyRequest->reference,
            'property_id' => $property->id,
            'ref_code' => $property->ref_code,
            'request_type' => $propertyRequest->request_type,
            'account_officer_id' => $accountOfficerId,
        ];

        // 1. Notify Admin(s)
        $admins = User::where('account_type', 'super-admin')->get();
        $this->notificationService->notifyMany(
            $admins,
            'property_request_received',
            "New Property Request ({$propertyRequest->reference})",
            "{$fullName} submitted a {$propertyRequest->request_type} request for \"{$property->title}\" ({$property->ref_code}).",
            $payloadData
        );

        // 2. Notify the Account Officer of the user that posted the property
        $officer = $accountOfficerId ? User::find($accountOfficerId) : null;
        if ($officer && !$admins->contains('id', $officer->id)) {
            $ownerName = $property->owner?->name ?? 'Listing Creator';
            $this->notificationService->notify(
                $officer,
                'property_request_received',
                "Property Request Assigned ({$propertyRequest->reference})",
                "{$fullName} submitted a {$propertyRequest->request_type} request for \"{$property->title}\" ({$property->ref_code}) posted by {$ownerName}.",
                $payloadData
            );
        }

        // 3. Notify the requesting user (when logged in)
        if ($requester) {
            $this->notificationService->notify(
                $requester,
                'property_request_submitted',
                'Property Request Submitted',
                "Your {$propertyRequest->request_type} request ({$propertyRequest->reference}) for \"{$property->title}\" ({$property->ref_code}) has been submitted to Admin and the listing's Account Officer.",
                $payloadData
            );
        }

        // Optional email alert to Admin and Account Officer (non-blocking)
        // $this->dispatchEmailAlerts($propertyRequest, $admins->all(), $officer);

        //admin
        $mailData = [
            "to" => 'admin',
            "title" => 'New Property Request Received',
            'request_type' => $propertyRequest->request_type,
            'property_title' => $property->title,
            'property_reference' => $propertyRequest->reference,
            'user_name' => $fullName,
            'user_email' => $email,
            'user_phone' => $phone,
            'request_date' => $data['preferred_date'],
            'user_message' => trim($data['message']),
        ];
        $admins = collect($admins->all());
        $admEmails = $admins->pluck('email')->filter()->unique()->values()->all();
        if (!empty($admEmails)) {
            Mail::to($admEmails)->send(new PropertyRequestEmail($mailData));
        }

        //accountofficer
        if($officer && $officer->email){
            $mailData = [
                "title" => 'New Property Request Received',
                "to" => 'accountofficer',
                'officerName' => $officer->name,
                'request_type' => $propertyRequest->request_type,
                'property_title' => $property->title,
                'property_reference' => $propertyRequest->reference,
                'user_name' => $fullName,
                'user_email' => $email,
                'user_phone' => $phone,
                'request_date' => $data['preferred_date'],
                'user_message' => trim($data['message']),
            ];
            Mail::to($officer->email)->send(new PropertyRequestEmail($mailData));
        }

        $mailData = [
            "to" => 'user',
            "title" => 'We Have Received Your Property Request – Haygents Systems',
            'request_type' => $propertyRequest->request_type,
            'property_title' => $property->title,
            'property_reference' => $propertyRequest->reference,
            'user_name' => $fullName,
            'user_email' => $email,
            'user_phone' => $phone,
            'request_date' => $data['preferred_date'],
            'user_message' => trim($data['message']),
        ];
        Mail::to($email)->send(new PropertyRequestEmail($mailData));

        return $propertyRequest;
    }

    // private function dispatchEmailAlerts(PropertyRequest $propertyRequest, array $admins, ?User $officer): void
    // {
    //     $recipients = collect($admins);
    //     if ($officer) {
    //         $recipients->push($officer);
    //     }

    //     $emails = $recipients->pluck('email')->filter()->unique()->values()->all();
    //     if (empty($emails)) {
    //         return;
    //     }

    //     try {
    //         $property = $propertyRequest->property;
    //         $body = "New Property Request: {$propertyRequest->reference}\n"
    //             . "Property: {$property->title} ({$property->ref_code})\n"
    //             . "Request Type: {$propertyRequest->request_type}\n"
    //             . "Requester: {$propertyRequest->full_name} ({$propertyRequest->email} / {$propertyRequest->phone})\n"
    //             . "Message: {$propertyRequest->message}\n";

    //         Mail::raw($body, function ($message) use ($emails, $propertyRequest) {
    //             $message->to($emails)
    //                 ->subject("HAYGENTS Property Request {$propertyRequest->reference}");
    //         });
    //     } catch (Throwable $e) {
    //         Log::warning('Unable to dispatch property request alert email.', [
    //             'property_request_id' => $propertyRequest->id,
    //             'error' => $e->getMessage(),
    //         ]);
    //     }
    // }

    private function resolveFallbackStaffId(): ?int
    {
        $marketer = User::where('account_type', 'staff')
            ->where('staff_role', 'marketer')
            ->orderBy('id')
            ->first();

        return $marketer?->id ?? User::where('account_type', 'staff')->orderBy('id')->value('id');
    }

    private function generateReference(): string
    {
        do {
            $candidate = 'REQ-' . strtoupper(Str::random(6));
        } while (PropertyRequest::where('reference', $candidate)->exists());

        return $candidate;
    }
}
