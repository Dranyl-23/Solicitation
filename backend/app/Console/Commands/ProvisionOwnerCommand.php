<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProvisionOwnerCommand extends Command
{
    protected $signature = 'app:provision-owner
                            {--name= : Full name of the sole owner/admin}
                            {--email= : Email address of the sole owner/admin}
                            {--password= : Strong password (min 12 characters)}
                            {--reset : Update credentials of the existing sole owner account}';

    protected $description = 'Privately provision or reset the sole owner/admin account (hard-enforces max 1 user).';

    public function handle(): int
    {
        $existingCount = User::query()->count();
        $isReset = (bool) $this->option('reset');

        if ($existingCount > 1) {
            $this->error('Integrity violation: multiple user accounts already exist. Resolve manually before running this command.');

            return self::FAILURE;
        }

        if ($existingCount === 1 && ! $isReset) {
            $this->error('An owner account already exists. Public or additional admin accounts are forbidden. Pass --reset to update the sole owner.');

            return self::FAILURE;
        }

        if ($existingCount === 0 && $isReset) {
            $this->error('No existing owner account found to reset. Run without --reset to create the sole owner account.');

            return self::FAILURE;
        }

        $existingOwner = $existingCount === 1 ? User::query()->first() : null;

        $name = trim((string) ($this->option('name') ?: $this->ask('Owner name', $existingOwner?->name ?? 'Site Owner')));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Owner email', $existingOwner?->email ?? ''))));
        $password = (string) ($this->option('password') ?: $this->secret('Owner password (min 12 characters)'));

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'email' => ['required', 'email:rfc', 'max:191'],
                'password' => ['required', 'string', 'min:12', 'max:128'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::INVALID;
        }

        $owner = DB::transaction(function () use ($existingOwner, $name, $email, $password): User {
            if ($existingOwner !== null) {
                $oldValues = [
                    'name' => $existingOwner->name,
                    'email' => $existingOwner->email,
                ];

                $existingOwner->forceFill([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'is_owner' => true,
                    'email_verified_at' => $existingOwner->email_verified_at ?? now(),
                ])->save();

                AuditLog::record(
                    action: 'owner.credentials_reset',
                    actor: $existingOwner,
                    auditable: $existingOwner,
                    oldValues: $oldValues,
                    newValues: ['name' => $name, 'email' => $email],
                    reason: 'CLI app:provision-owner --reset',
                );

                return $existingOwner;
            }

            if (User::query()->lockForUpdate()->count() >= 1) {
                throw new \RuntimeException('Single-owner constraint prevented creating a second user.');
            }

            $created = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'is_owner' => true,
            ]);
            $created->forceFill(['email_verified_at' => now()])->save();

            AuditLog::record(
                action: 'owner.provisioned',
                actor: $created,
                auditable: $created,
                newValues: ['name' => $name, 'email' => $email],
                reason: 'CLI app:provision-owner',
            );

            return $created;
        });

        $verb = $isReset ? 'updated' : 'provisioned';
        $this->info("Sole owner account {$verb} successfully for {$owner->email}.");

        return self::SUCCESS;
    }
}
