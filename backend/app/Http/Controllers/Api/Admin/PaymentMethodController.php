<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentMethodRequest;
use App\Http\Resources\AdminPaymentMethodResource;
use App\Models\AuditLog;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\ReceiptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class PaymentMethodController extends Controller
{
    public function index(): JsonResponse
    {
        $methods = PaymentMethod::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => AdminPaymentMethodResource::collection($methods)->resolve(),
        ]);
    }

    public function store(
        StorePaymentMethodRequest $request,
        ReceiptStorageService $storageService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $validated = $request->validated();

        $qrPath = null;
        if ($request->hasFile('qr_image')) {
            /** @var UploadedFile $qrFile */
            $qrFile = $request->file('qr_image');
            $qrPath = $storageService->storePublicImage($qrFile, 'payment-qr', 'qr_image');
        }

        $method = PaymentMethod::query()->create([
            'name' => trim((string) $validated['name']),
            'channel_type' => $validated['channel_type'],
            'account_name' => trim((string) $validated['account_name']),
            'account_number' => trim((string) $validated['account_number']),
            'bank_name' => isset($validated['bank_name']) ? trim((string) $validated['bank_name']) : null,
            'instructions' => $validated['instructions'] ?? null,
            'qr_image_path' => $qrPath,
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        AuditLog::record(
            action: 'payment_method.created',
            actor: $owner,
            auditable: $method,
            newValues: [
                'name' => $method->name,
                'channel_type' => $method->channel_type->value,
                'is_active' => $method->is_active,
            ],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new AdminPaymentMethodResource($method))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        StorePaymentMethodRequest $request,
        PaymentMethod $paymentMethod,
        ReceiptStorageService $storageService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $validated = $request->validated();

        $oldValues = [
            'name' => $paymentMethod->name,
            'channel_type' => $paymentMethod->channel_type->value,
            'is_active' => $paymentMethod->is_active,
        ];

        $qrPath = $paymentMethod->qr_image_path;
        $oldQrToDelete = null;

        if ($request->boolean('remove_qr_image') && $paymentMethod->qr_image_path !== null) {
            $oldQrToDelete = $paymentMethod->qr_image_path;
            $qrPath = null;
        }

        if ($request->hasFile('qr_image')) {
            /** @var UploadedFile $qrFile */
            $qrFile = $request->file('qr_image');
            $uploadedPath = $storageService->storePublicImage($qrFile, 'payment-qr', 'qr_image');
            if ($paymentMethod->qr_image_path !== null) {
                $oldQrToDelete = $paymentMethod->qr_image_path;
            }
            $qrPath = $uploadedPath;
        }

        $paymentMethod->fill([
            'name' => trim((string) $validated['name']),
            'channel_type' => $validated['channel_type'],
            'account_name' => trim((string) $validated['account_name']),
            'account_number' => trim((string) $validated['account_number']),
            'bank_name' => isset($validated['bank_name']) ? trim((string) $validated['bank_name']) : null,
            'instructions' => $validated['instructions'] ?? null,
            'qr_image_path' => $qrPath,
            'is_active' => (bool) ($validated['is_active'] ?? $paymentMethod->is_active),
            'sort_order' => (int) ($validated['sort_order'] ?? $paymentMethod->sort_order),
        ])->save();

        if ($oldQrToDelete !== null) {
            $storageService->deleteQuietly('public', $oldQrToDelete);
        }

        AuditLog::record(
            action: 'payment_method.updated',
            actor: $owner,
            auditable: $paymentMethod,
            oldValues: $oldValues,
            newValues: [
                'name' => $paymentMethod->name,
                'channel_type' => $paymentMethod->channel_type->value,
                'is_active' => $paymentMethod->is_active,
            ],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new AdminPaymentMethodResource($paymentMethod->fresh()))
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(
        Request $request,
        PaymentMethod $paymentMethod,
        ReceiptStorageService $storageService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $oldValues = [
            'id' => $paymentMethod->id,
            'name' => $paymentMethod->name,
            'channel_type' => $paymentMethod->channel_type->value,
        ];
        $qrToDelete = $paymentMethod->qr_image_path;

        // PaymentSubmission retains immutable method snapshots & nullable FK.
        $paymentMethod->delete();
        $storageService->deleteQuietly('public', $qrToDelete);

        AuditLog::record(
            action: 'payment_method.deleted',
            actor: $owner,
            oldValues: $oldValues,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['message' => 'Payment method deleted.']);
    }
}
