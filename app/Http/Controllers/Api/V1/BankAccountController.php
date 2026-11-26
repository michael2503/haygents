<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SaveBankAccountRequest;
use App\Http\Resources\UserBankAccountResource;
use App\Models\UserBankAccount;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BankAccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $account = UserBankAccount::where('user_id', $request->user()->id)->first();

        return response()->json([
            'success' => true,
            'data' => [
                'has_bank_account' => $account !== null,
                'bank_account' => $account ? new UserBankAccountResource($account) : null,
            ],
        ]);
    }

    public function store(SaveBankAccountRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        try {
            $result = DB::transaction(function () use ($user, $validated) {
                $existing = UserBankAccount::where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return ['conflict' => true, 'account' => $existing];
                }

                $account = UserBankAccount::create([
                    'user_id' => $user->id,
                    'bank_name' => trim($validated['bank_name']),
                    'bank_code' => isset($validated['bank_code']) ? trim($validated['bank_code']) : null,
                    'account_number' => $validated['account_number'],
                    'account_name' => trim($validated['account_name']),
                    'account_type' => $validated['account_type'] ?? 'savings',
                    'currency' => $validated['currency'] ?? 'NGN',
                    'is_verified' => false,
                ]);

                return ['conflict' => false, 'account' => $account];
            });
        } catch (QueryException $e) {
            $existing = UserBankAccount::where('user_id', $user->id)->first();
            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only add one bank account. Please edit your existing bank account details instead.',
                    'data' => [
                        'bank_account' => new UserBankAccountResource($existing),
                    ],
                ], 409);
            }

            throw $e;
        }

        if ($result['conflict']) {
            return response()->json([
                'success' => false,
                'message' => 'You can only add one bank account. Please edit your existing bank account details instead.',
                'data' => [
                    'bank_account' => new UserBankAccountResource($result['account']),
                ],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bank account details added successfully.',
            'data' => [
                'bank_account' => new UserBankAccountResource($result['account']),
            ],
        ], 201);
    }

    public function update(SaveBankAccountRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $account = UserBankAccount::where('user_id', $user->id)->first();

        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'No bank account details found. Please add your bank account first.',
            ], 404);
        }

        $newBankName = trim($validated['bank_name']);
        $newBankCode = isset($validated['bank_code']) ? trim($validated['bank_code']) : $account->bank_code;
        $newAccountNumber = $validated['account_number'];

        $accountDetailsChanged = $account->bank_name !== $newBankName
            || $account->bank_code !== $newBankCode
            || $account->account_number !== $newAccountNumber;

        $account->fill([
            'bank_name' => $newBankName,
            'bank_code' => $newBankCode,
            'account_number' => $newAccountNumber,
            'account_name' => trim($validated['account_name']),
            'account_type' => $validated['account_type'] ?? $account->account_type,
            'currency' => $validated['currency'] ?? $account->currency,
            'is_verified' => $accountDetailsChanged ? false : $account->is_verified,
        ]);
        $account->save();

        return response()->json([
            'success' => true,
            'message' => 'Bank account details updated successfully.',
            'data' => [
                'bank_account' => new UserBankAccountResource($account),
            ],
        ]);
    }
}
