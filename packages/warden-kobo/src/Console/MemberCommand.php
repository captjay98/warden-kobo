<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Workspace\Workspace;

/**
 * `warden:member {phone} {name} {--password=}` (R22.5, design 20.9): the owner creates a verified member in the live workspace,
 * for staff and other owner-assigned roles. An existing phone is left exactly as it is, so a deploy can run this again.
 * A generated password is printed once and never stored in clear.
 */
final class MemberCommand extends Command
{
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $signature = 'warden:member {phone : The member\'s phone number} {name : The member\'s name} {--password= : At least 8 characters; generated when omitted}';

    protected $description = 'Create a verified member account in the live workspace (owner only)';

    public function handle(): int
    {
        try {
            $phone = PhoneNumber::parse((string) $this->argument('phone'))->format();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $name = trim((string) $this->argument('name'));
        if ($name === '' || mb_strlen($name) > 60) {
            $this->error('The name is 1 to 60 characters.');

            return self::FAILURE;
        }
        if (DB::table('users')->where('kind', 'member')->where('phone', $phone)->exists()) {
            $this->info("A member with {$phone} already exists; nothing was changed.");

            return self::SUCCESS;
        }
        $given = (string) $this->option('password');
        if ($given !== '' && mb_strlen($given) < 8) {
            $this->error('The password must be at least 8 characters.');

            return self::FAILURE;
        }
        $password = $given !== '' ? $given : self::generate();

        $now = now();
        DB::table('users')->insert([
            'name' => $name, 'email' => null, 'password' => Hash::make($password), 'kind' => 'member', 'phone' => $phone,
            'phone_verified_at' => $now, 'workspace_id' => Workspace::live()->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->info("Member '{$name}' ({$phone}) is ready and verified.");
        if ($given === '') {
            $this->line("Password: {$password}");
            $this->line('This is the only time it is shown.');
        }

        return self::SUCCESS;
    }

    private static function generate(): string
    {
        $out = '';
        for ($i = 0; $i < 12; $i++) {
            $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $out;
    }
}
