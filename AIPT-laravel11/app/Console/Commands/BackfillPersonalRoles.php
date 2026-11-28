<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class BackfillPersonalRoles extends Command
{
    protected $signature = 'users:backfill-personal-roles {--apply : Write personal roles. Without this flag the command only reports.}';

    protected $description = 'Create an empty Spatie role named after each user username that does not already have one';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $created = 0;
        $skipped = 0;
        $failed = 0;

        if (! $apply) {
            $this->info('Dry run. Pass --apply to write.');
        }

        $duplicateUsernames = DB::table('users')
            ->select('username')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->groupBy('username')
            ->havingRaw('count(*) > 1')
            ->pluck('username')
            ->all();

        foreach ($duplicateUsernames as $username) {
            $count = DB::table('users')->where('username', $username)->count();
            $this->warn("Skipped duplicate username {$username} ({$count} users).");
            $skipped += $count;
        }

        $users = DB::table('users')
            ->whereNull('deleted_at')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->orderBy('id')
            ->get(['id', 'username']);

        foreach ($users as $user) {
            if (in_array($user->username, $duplicateUsernames, true)) {
                continue;
            }

            $existing = Role::query()
                ->where('name', $user->username)
                ->where('guard_name', 'web')
                ->first();

            if ($existing) {
                $skipped++;
                continue;
            }

            if (! $apply) {
                $created++;
                $this->line("Would create personal role {$user->username} for user {$user->id}.");
                continue;
            }

            try {
                DB::transaction(function () use ($user) {
                    $role = Role::create([
                        'name' => $user->username,
                        'guard_name' => 'web',
                    ]);

                    DB::table('users')->where('id', $user->id)->update([
                        'role_id' => $role->id,
                    ]);

                    DB::table('model_has_roles')
                        ->where('model_id', $user->id)
                        ->where('model_type', User::class)
                        ->delete();

                    DB::table('model_has_roles')->insert([
                        'role_id' => $role->id,
                        'model_type' => User::class,
                        'model_id' => $user->id,
                    ]);
                });
                $created++;
                $this->line("Created personal role {$user->username} for user {$user->id}.");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("Failed user {$user->id} ({$user->username}): {$e->getMessage()}");
            }
        }

        $this->info("Created: {$created}");
        $this->info("Skipped: {$skipped}");
        $this->info("Failed: {$failed}");

        return self::SUCCESS;
    }
}
