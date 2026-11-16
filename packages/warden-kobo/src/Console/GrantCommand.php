<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Parties\Grants;

/**
 * `warden:grant {phone} {role} {--scope=}` (R22.5): the owner gives a member origin, destination, resolver or seller. Origin,
 * destination and seller are scoped to a location or supplier ref; resolver is not. A repeat is the same grant. No screen or
 * route creates a grant.
 */
final class GrantCommand extends Command
{
    protected $signature = 'warden:grant {phone : The member\'s phone number} {role : origin, destination, resolver or seller} {--scope= : The location or supplier ref; not for resolver}';

    protected $description = 'Give a member a role that is not named per deal (owner only)';

    public function handle(Grants $grants): int
    {
        try {
            $phone = PhoneNumber::parse((string) $this->argument('phone'))->format();
            $member = WkUser::query()->where('kind', 'member')->where('phone', $phone)->first();
            if ($member === null) {
                $this->error("No member has {$phone}. Create one with warden:member first.");

                return self::FAILURE;
            }
            $scope = (string) $this->option('scope');
            $grants->grant($member, (string) $this->argument('role'), $scope === '' ? null : $scope);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("{$member->name} holds {$this->argument('role')}".($this->option('scope') ? " for {$this->option('scope')}" : '').'.');

        return self::SUCCESS;
    }
}
