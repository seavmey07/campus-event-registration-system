<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates three accounts for LOCAL TESTING ONLY. Never use them in production.
 */
class RoleUserSeeder extends Seeder
{
    // CHANGE THIS to your own local testing password before you run the seeder.
    private const DEMO_PASSWORD = 'ChangeMe-Local-123';

    public function run(): void
    {
        $accounts = [
            ['name' => 'Test Admin', 'email' => 'admin@example.com', 'role' => User::ROLE_ADMIN],
            ['name' => 'Test Organizer', 'email' => 'organizer@example.com', 'role' => User::ROLE_ORGANIZER],
            ['name' => 'Test Attendee', 'email' => 'attendee@example.com', 'role' => User::ROLE_ATTENDEE],
        ];

        foreach ($accounts as $account) {
            // Find the user by email, or start a new one. Running the seeder twice makes no duplicates.
            $user = User::firstOrNew(['email' => $account['email']]);

            $user->name = $account['name'];

            // Set the password only for a new account, so a password you changed later is kept.
            if (! $user->exists) {
                $user->password = Hash::make(self::DEMO_PASSWORD);
            }

            // The role is set directly (not through $fillable, which does not contain 'role').
            $user->role = $account['role'];
            $user->email_verified_at ??= now();

            $user->save();
        }
    }
}
