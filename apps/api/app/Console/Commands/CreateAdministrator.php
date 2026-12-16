<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdministrator extends Command
{
    protected $signature = 'app:create-admin {--email=admin@mail.com : Administrator email address}';

    protected $description = 'Create or promote a user to Super Administrator';

    public function handle(): int
    {
        $role = Role::query()->where('slug', 'super-administrator')->first();

        if (! $role) {
            $this->error('Roles are not seeded. Run: php artisan migrate --seed');

            return self::FAILURE;
        }

        $name = text('Administrator name', default: 'Administrator', required: true);
        $email = $this->option('email') ?: text('Administrator email', required: true, validate: ['email' => 'email']);
        $secret = password('Administrator password', required: true, validate: ['password' => 'min:12'], hint: 'Use at least 12 characters.');

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($secret)],
        );
        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->info("Administrator ready: {$user->email}");

        return self::SUCCESS;
    }
}
