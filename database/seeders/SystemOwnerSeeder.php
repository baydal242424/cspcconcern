<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The person who owns the system, built in as its System Admin.
 *
 * Without this, a fresh server has no administrator at all: everyone who
 * signs in with a my.cspc.edu.ph address is made a Student, and the only
 * way to an admin is editing the database by hand -- which is how it was
 * done on Laravel Cloud, and why a second deployment did not know who the
 * owner was.
 *
 * Signing in with Google never changes the role of an account that already
 * exists, so once this has run, the owner's first sign-in lands on the
 * administrator's pages. Running it again changes nothing that is right.
 */
class SystemOwnerSeeder extends Seeder
{
    public const EMAIL = 'chrbaydal@my.cspc.edu.ph';

    public function run(): void
    {
        $adminRole = Role::where('name', 'System Admin')->value('id');

        if (! $adminRole) {
            $this->command?->warn('No System Admin role yet; run RoleSeeder first.');

            return;
        }

        $owner = User::withTrashed()->firstOrNew(['email' => self::EMAIL]);

        if (! $owner->exists) {
            $owner->fill([
                'name' => 'Christian Rey B. Baydal',
                // Sign-in is Google only; this password is never used.
                'password' => bcrypt(Str::random(40)),
                'department' => 'College of Computer Studies',
            ]);
        }

        $owner->forceFill([
            'role_id' => $adminRole,
            'status' => 'approved',
            // An administrator is never offered in the demo sign-in list.
            'demo_signin' => false,
        ]);

        if ($owner->trashed()) {
            $owner->restore();
        }

        $owner->save();
    }
}
