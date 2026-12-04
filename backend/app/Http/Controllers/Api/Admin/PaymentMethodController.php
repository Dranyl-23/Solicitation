<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentMethodRequest;
use App\Http\Resources\AdminPaymentMethodResource;
use App\Mail\OwnerSecurityChangeAlertMail;
use App\Models\AuditLog;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\ReceiptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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

        $newValues = $this->auditSnapshot($method, $storageService);

        AuditLog::record(
            action: 'payment_method.created',
            actor: $owner,
            auditable: $method,
            newValues: $newValues,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $this->notifyOwnerSafely(
            owner: $owner,
            eventTitle: 'Receiving payment method added',
            actionCode: 'payment_method.created',
            targetLabel: "{$method->name} ({$method->channel_type->value})",
            changes: $this->diffSnapshots([], $newValues),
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

        // Capture complete pre-change snapshot (including old QR SHA-256) BEFORE mutating or deleting files.
        $oldValues = $this->auditSnapshot($paymentMethod, $storageService);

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
            $storageService->deleteQuietly($storageService->publicMediaDisk(), $oldQrToDelete);
        }

        $newValues = $this->auditSnapshot($paymentMethod, $storageService);

        AuditLog::record(
            action: 'payment_method.updated',
            actor: $owner,
            auditable: $paymentMethod,
            oldValues: $oldValues,
            newValues: $newValues,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $changes = $this->diffSnapshots($oldValues, $newValues);
        if ($changes !== []) {
            $this->notifyOwnerSafely(
                owner: $owner,
                eventTitle: 'Receiving payment method updated',
                actionCode: 'payment_method.updated',
                targetLabel: "{$paymentMethod->name} ({$paymentMethod->channel_type->value})",
                changes: $changes,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );
        }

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
        $oldSnapshot = $this->auditSnapshot($paymentMethod, $storageService);
        $oldValues = [
            'id' => $paymentMethod->id,
            ...$oldSnapshot,
        ];
        $targetLabel = "{$paymentMethod->name} ({$paymentMethod->channel_type->value})";
        $qrToDelete = $paymentMethod->qr_image_path;

        // PaymentSubmission retains immutable method snapshots & nullable FK.
        $paymentMethod->delete();
        $storageService->deleteQuietly($storageService->publicMediaDisk(), $qrToDelete);

        AuditLog::record(
            action: 'payment_method.deleted',
            actor: $owner,
            auditable: $paymentMethod,
            oldValues: $oldValues,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $this->notifyOwnerSafely(
            owner: $owner,
            eventTitle: 'Receiving payment method removed',
            actionCode: 'payment_method.deleted',
            targetLabel: $targetLabel,
            changes: $this->diffSnapshots($oldSnapshot, []),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['message' => 'Payment method deleted.']);
    }

    /** @return array<string, mixed> */
    private function auditSnapshot(PaymentMethod $method, ReceiptStorageService $storageService): array
    {
        return [
            'name' => $method->name,
            'channel_type' => $method->channel_type->value,
            'account_name' => $method->account_name,
            'account_number' => $method->account_number,
            'bank_name' => $method->bank_name,
            'instructions' => $method->instructions,
            'qr_image_path' => $method->qr_image_path,
            'qr_image_sha256' => $storageService->hashStoredFile($storageService->publicMediaDisk(), $method->qr_image_path),
            'is_active' => $method->is_active,
            'sort_order' => $method->sort_order,
        ];
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     * @return array<int, array{field: string, before: string, after: string}>
     */
    private function diffSnapshots(array $oldValues, array $newValues): array
    {
        $labels = [
            'name' => 'Method Name',
            'channel_type' => 'Channel Type',
            'account_name' => 'Account Name',
            'account_number' => 'Account Number',
            'bank_name' => 'Bank Name',
            'instructions' => 'Transfer Instructions',
            'qr_image_sha256' => 'QR Image Fingerprint (SHA-256)',
            'is_active' => 'Public Status',
            'sort_order' => 'Display Order',
        ];

        $changes = [];
        foreach ($labels as $key => $label) {
            $before = $oldValues[$key] ?? null;
            $after = $newValues[$key] ?? null;
            if ($before === $after) {
                continue;
            }

            $changes[] = [
                'field' => $label,
                'before' => $this->formatAuditValue($key, $before),
                'after' => $this->formatAuditValue($key, $after),
            ];
        }

        return $changes;
    }

    private function formatAuditValue(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '(none)';
        }

        if (is_bool($value)) {
            return $value ? 'Active (Visible)' : 'Inactive (Hidden)';
        }

        $text = (string) $value;
        if ($key === 'qr_image_sha256' && strlen($text) > 16) {
            return substr($text, 0, 16).'…';
        }

        return mb_strlen($text) > 200 ? mb_substr($text, 0, 197).'…' : $text;
    }

    /**
     * @param  array<int, array{field: string, before: string, after: string}>  $changes
     */
    private function notifyOwnerSafely(
        User $owner,
        string $eventTitle,
        string $actionCode,
        string $targetLabel,
        array $changes,
        ?string $ipAddress,
        ?string $userAgent,
    ): void {
        if (! is_string($owner->email) || ! filter_var($owner->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($owner->email)->send(new OwnerSecurityChangeAlertMail(
                eventTitle: $eventTitle,
                actionCode: $actionCode,
                targetLabel: $targetLabel,
                changes: $changes,
                actorEmail: $owner->email,
                ipAddress: $ipAddress,
                userAgent: $userAgent,
                adminPath: '/admin/payment-methods',
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to send owner payment method security alert email.', [
                'action' => $actionCode,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
