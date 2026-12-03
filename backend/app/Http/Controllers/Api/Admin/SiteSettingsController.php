<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Http\Resources\PublicSiteSettingResource;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ReceiptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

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

        $oldSnapshot = [
            'site_title' => $settings->site_title,
            'goal_amount' => number_format((float) $settings->goal_amount, 2, '.', ''),
            'contact_email' => $settings->contact_email,
        ];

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
            $storageService->deleteQuietly('public', $oldPortraitToDelete);
        }

        AuditLog::record(
            action: 'settings.updated',
            actor: $owner,
            auditable: $settings,
            oldValues: $oldSnapshot,
            newValues: [
                'site_title' => $settings->site_title,
                'goal_amount' => number_format((float) $settings->goal_amount, 2, '.', ''),
                'contact_email' => $settings->contact_email,
            ],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new PublicSiteSettingResource($settings->fresh()))
            ->response()
            ->setStatusCode(200);
    }
}
