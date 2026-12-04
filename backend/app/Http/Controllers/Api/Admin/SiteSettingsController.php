<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Http\Resources\PublicSiteSettingResource;
use App\Mail\OwnerSecurityChangeAlertMail;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ReceiptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SiteSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return (new PublicSiteSettingResource(SiteSetting::current()))
            ->response()
            ->setStatusCode(200);
    }

    public function update(
        UpdateSiteSettingsRequest $request,
        ReceiptStorageService $storageService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $settings = SiteSetting::current();

        // Capture full pre-change snapshot (including portrait & policy hashes) BEFORE mutating or deleting files.
        $oldSnapshot = $this->auditSnapshot($settings, $storageService);

        $validated = $request->validated();
        $newPortraitPath = $settings->portrait_path;
        $oldPortraitToDelete = null;

        if ($request->boolean('remove_portrait') && $settings->portrait_path !== null) {
            $oldPortraitToDelete = $settings->portrait_path;
            $newPortraitPath = null;
        }

        if ($request->hasFile('portrait')) {
            /** @var UploadedFile $portraitFile */
            $portraitFile = $request->file('portrait');
            $uploadedPath = $storageService->storePublicImage($portraitFile, 'portraits', 'portrait');
            if ($settings->portrait_path !== null) {
                $oldPortraitToDelete = $settings->portrait_path;
            }
            $newPortraitPath = $uploadedPath;
        }

        $settings->fill([
            'site_title' => trim((string) $validated['site_title']),
            'tagline' => isset($validated['tagline']) ? trim((string) $validated['tagline']) : null,
            'owner_display_name' => isset($validated['owner_display_name']) ? trim((string) $validated['owner_display_name']) : null,
            'story_title' => isset($validated['story_title']) ? trim((string) $validated['story_title']) : null,
            'story_body' => $validated['story_body'] ?? null,
            'goal_amount' => bcadd((string) $validated['goal_amount'], '0', 2),
            'contact_email' => isset($validated['contact_email']) ? strtolower(trim((string) $validated['contact_email'])) : null,
            'contact_note' => $validated['contact_note'] ?? null,
            'privacy_policy' => $validated['privacy_policy'] ?? null,
            'donation_policy' => $validated['donation_policy'] ?? null,
            'portrait_path' => $newPortraitPath,
        ])->save();

        if ($oldPortraitToDelete !== null) {
            $storageService->deleteQuietly($storageService->publicMediaDisk(), $oldPortraitToDelete);
        }

        $newSnapshot = $this->auditSnapshot($settings, $storageService);

        AuditLog::record(
            action: 'settings.updated',
            actor: $owner,
            auditable: $settings,
            oldValues: $oldSnapshot,
            newValues: $newSnapshot,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $sensitiveChanges = $this->diffSensitiveSettings($oldSnapshot, $newSnapshot);
        if ($sensitiveChanges !== []) {
            $this->notifyOwnerSafely(
                owner: $owner,
                changes: $sensitiveChanges,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );
        }

        return (new PublicSiteSettingResource($settings->fresh()))
            ->response()
            ->setStatusCode(200);
    }

    /** @return array<string, mixed> */
    private function auditSnapshot(SiteSetting $settings, ReceiptStorageService $storageService): array
    {
        return [
            'site_title' => $settings->site_title,
            'tagline' => $settings->tagline,
            'owner_display_name' => $settings->owner_display_name,
            'story_title' => $settings->story_title,
            'story_body_sha256' => $this->hashText($settings->story_body),
            'goal_amount' => bcadd((string) $settings->goal_amount, '0', 2),
            'contact_email' => $settings->contact_email,
            'contact_note' => $settings->contact_note,
            'privacy_policy_sha256' => $this->hashText($settings->privacy_policy),
            'donation_policy_sha256' => $this->hashText($settings->donation_policy),
            'portrait_path' => $settings->portrait_path,
            'portrait_sha256' => $storageService->hashStoredFile($storageService->publicMediaDisk(), $settings->portrait_path),
        ];
    }

    private function hashText(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return hash('sha256', $value);
    }

    /**
     * Alert the owner whenever high-impact financial or contact settings change.
     *
     * @param  array<string, mixed>  $oldSnapshot
     * @param  array<string, mixed>  $newSnapshot
     * @return array<int, array{field: string, before: string, after: string}>
     */
    private function diffSensitiveSettings(array $oldSnapshot, array $newSnapshot): array
    {
        $changes = [];

        if (($oldSnapshot['goal_amount'] ?? null) !== ($newSnapshot['goal_amount'] ?? null)) {
            $changes[] = [
                'field' => 'Fundraising Goal (PHP)',
                'before' => $this->formatPhpDecimal((string) ($oldSnapshot['goal_amount'] ?? '0.00')),
                'after' => $this->formatPhpDecimal((string) ($newSnapshot['goal_amount'] ?? '0.00')),
            ];
        }

        if (($oldSnapshot['contact_email'] ?? null) !== ($newSnapshot['contact_email'] ?? null)) {
            $changes[] = [
                'field' => 'Public Contact Email',
                'before' => (string) ($oldSnapshot['contact_email'] ?? '(none)'),
                'after' => (string) ($newSnapshot['contact_email'] ?? '(none)'),
            ];
        }

        return $changes;
    }

    private function formatPhpDecimal(string $decimal): string
    {
        $normalized = bcadd($decimal, '0', 2);
        [$intPart, $fracPart] = explode('.', $normalized);
        $grouped = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $intPart);

        return "PHP {$grouped}.{$fracPart}";
    }

    /**
     * @param  array<int, array{field: string, before: string, after: string}>  $changes
     */
    private function notifyOwnerSafely(
        User $owner,
        array $changes,
        ?string $ipAddress,
        ?string $userAgent,
    ): void {
        if (! is_string($owner->email) || ! filter_var($owner->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($owner->email)->send(new OwnerSecurityChangeAlertMail(
                eventTitle: 'Site fundraising goal or contact email updated',
                actionCode: 'settings.updated',
                targetLabel: 'Site Settings',
                changes: $changes,
                actorEmail: $owner->email,
                ipAddress: $ipAddress,
                userAgent: $userAgent,
                adminPath: '/admin/settings',
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to send owner site settings security alert email.', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
