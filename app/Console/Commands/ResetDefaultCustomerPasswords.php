<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Accounts created by the app used to share one password. This replaces it with
 * a random one for customers who still have it. Admins, sales officers and
 * dealers are never touched, and the app (OTP sign-in) is not affected.
 *
 *   php artisan customers:reset-default-passwords           count only
 *   php artisan customers:reset-default-passwords --apply   change them
 */
class ResetDefaultCustomerPasswords extends Command
{
    const OLD_DEFAULT_PASSWORD = '123562';

    protected $signature = 'customers:reset-default-passwords {--apply : Change the passwords; without it, only count them}';

    protected $description = 'Replace the old shared password on customer accounts with a random one';

    public function handle()
    {
        $apply   = (bool) $this->option('apply');
        $checked = 0;
        $matched = 0;

        $this->line('Database: '.config('database.connections.mysql.database').' on '.config('database.connections.mysql.host'));

        // Customers only: has the "user" role and no other role.
        DB::table('users')
            ->select('users.id', 'users.password')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('role_users')
                    ->join('roles', 'roles.id', '=', 'role_users.role_id')
                    ->whereColumn('role_users.user_id', 'users.id')
                    ->where('roles.slug', 'user');
            })
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('role_users')
                    ->join('roles', 'roles.id', '=', 'role_users.role_id')
                    ->whereColumn('role_users.user_id', 'users.id')
                    ->where('roles.slug', '!=', 'user');
            })
            ->chunkById(200, function ($users) use ($apply, &$checked, &$matched) {
                foreach ($users as $user) {
                    $checked++;
                    if (empty($user->password) || !Hash::check(self::OLD_DEFAULT_PASSWORD, $user->password)) {
                        continue;
                    }
                    $matched++;
                    if ($apply) {
                        DB::table('users')->where('id', $user->id)
                            ->update(['password' => Hash::make(Str::random(32))]);
                    }
                }
            }, 'users.id', 'id');

        $this->line('Customer accounts checked: '.$checked);
        $this->info($apply
            ? 'Passwords changed: '.$matched
            : 'Accounts with the shared password: '.$matched.' (nothing changed; add --apply to change them)');

        return 0;
    }
}
