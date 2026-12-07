<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class GrantAdminAccess extends Command
{
    /**
     * @var string
     */
    protected $signature = 'vio:admin {email : Email of the user who gets admin-panel access}';

    /**
     * @var string
     */
    protected $description = 'Grant access to the /admin panel (creates the user if it does not exist)';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->components->error("[{$email}] is not a valid email address.");

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = new User([
                'name' => text('Name', required: true),
                'email' => $email,
                'password' => password(
                    'Password',
                    required: true,
                    validate: fn (string $value): ?string => Str::length($value) < 12
                        ? 'Use at least 12 characters.'
                        : null,
                ),
            ]);
            $user->email_verified_at = now();
        }

        $user->is_admin = true;
        $user->save();

        $this->components->info("{$email} can now sign in at /admin.");

        return self::SUCCESS;
    }
}
