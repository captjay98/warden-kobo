<?php

declare(strict_types=1);

namespace App\Services\Settings;

use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;

/**
 * The member's own settings (design §8, Screen 23): profile fields the member owns — their display
 * name and an optional email. Account facts the app never owns (kind, phone, workspace) are not
 * editable here, and the update is a plain save on the package's `users` row — never an insert.
 */
final class SettingsService
{
    /**
     * @param  array{name?: string, email?: string}  $input
     * @return array<string, mixed> the updated fields
     */
    public function update(WkUser $user, array $input): array
    {
        $updated = [];

        if (isset($input['name']) && trim((string) $input['name']) !== '') {
            $user->name = mb_substr(trim((string) $input['name']), 0, 60);
            $updated[] = 'name';
        }
        if (array_key_exists('email', $input)) {
            $email = $input['email'] === null || trim((string) $input['email']) === ''
                ? null
                : mb_substr(trim((string) $input['email']), 0, 255);
            $user->email = $email;
            $updated[] = 'email';
        }

        if ($updated !== []) {
            $user->updated_at = Clocks::forWorkspace((int) $user->workspace_id)->now();
            $user->save();
        }

        return ['updated' => $updated, 'user' => $user];
    }
}
