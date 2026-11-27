<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One member's app settings. A member with no row has the defaults (everything on). */
final class MemberSetting extends Model
{
    protected $table = 'member_settings';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['renewal_reminder' => 'boolean', 'haptics' => 'boolean'];
    }

    /** @return array{renewal_reminder: bool, haptics: bool} */
    public static function forUser(int $userId): array
    {
        $row = self::query()->where('user_id', $userId)->first();

        return ['renewal_reminder' => $row === null ? true : (bool) $row->renewal_reminder, 'haptics' => $row === null ? true : (bool) $row->haptics];
    }
}
