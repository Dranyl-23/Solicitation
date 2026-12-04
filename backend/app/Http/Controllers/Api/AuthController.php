<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OwnerLoginRequest;
use App\Http\Requests\Auth\UpdateOwnerPasswordRequest;
use App\Http\Requests\Auth\UpdateOwnerProfileRequest;
use App\Mail\OwnerSecurityChangeAlertMail;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    public function login(OwnerLoginRequest $request): JsonResponse
    {
        $credentials = [
            'email' => strtolower(trim((string) $request->validated('email'))),
            'password' => (string) $request->validated('password'),
        ];

        if (! Auth::guard('web')->attempt($credentials)) {
            AuditLog::record(
                action: 'auth.login_failed',
                newValues: ['email' => $credentials['email']],
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );

            return response()->json([
                'message' => 'The provided credentials are incorrect.',
            ], 422);
        }

        /** @var User|null $user */
        $user = Auth::guard('web')->user();

        if ($user === null || ! $user->isOwner()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'message' => 'Forbidden. Owner access required.',
            ], 403);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        AuditLog::record(
            action: 'auth.login_succeeded',
            actor: $user,
            auditable: $user,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null) {
            AuditLog::record(
                action: 'auth.logout',
                actor: $user,
                auditable: $user,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Signed out successfully.']);
    }

    public function updateProfile(UpdateOwnerProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $oldValues = ['name' => $user->name, 'email' => $user->email];

        $user->forceFill([
            'name' => trim((string) $request->validated('name')),
            'email' => strtolower(trim((string) $request->validated('email'))),
        ])->save();

        AuditLog::record(
            action: 'auth.profile_updated',
            actor: $user,
            auditable: $user,
            oldValues: $oldValues,
            newValues: ['name' => $user->name, 'email' => $user->email],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if (strtolower($oldValues['email']) !== strtolower($user->email) && filter_var($oldValues['email'], FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::to($oldValues['email'])->send(new OwnerSecurityChangeAlertMail(
                    eventTitle: 'Owner login email updated',
                    actionCode: 'auth.profile_updated',
                    targetLabel: 'Owner Account',
                    changes: [
                        [
                            'field' => 'Owner Login Email',
                            'before' => $oldValues['email'],
                            'after' => $user->email,
                        ],
                    ],
                    actorEmail: $user->email,
                    ipAddress: $request->ip(),
                    userAgent: $request->userAgent(),
                    adminPath: '/admin/profile',
                ));
            } catch (\Throwable $e) {
                Log::warning('Failed to send owner email change security alert.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function updatePassword(UpdateOwnerPasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make((string) $request->validated('password')),
        ])->save();

        // Rotate current session ID and revoke any other active owner sessions.
        $currentSessionId = null;
        if ($request->hasSession()) {
            $request->session()->regenerate();
            $currentSessionId = $request->session()->getId();
        }

        $sessionsTable = (string) config('session.table', 'sessions');
        if (config('session.driver') === 'database' && Schema::hasTable($sessionsTable)) {
            $query = DB::table($sessionsTable)->where('user_id', $user->id);
            if ($currentSessionId !== null && $currentSessionId !== '') {
                $query->where('id', '!=', $currentSessionId);
            }
            $query->delete();
        }

        AuditLog::record(
            action: 'auth.password_changed',
            actor: $user,
            auditable: $user,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['message' => 'Password updated successfully.']);
    }
}
