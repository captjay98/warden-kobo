<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;

/**
 * One judge's sandbox, or the owner's (design 3). It owns a clock offset: the Time Machine moves only this workspace.
 *
 * @property int $id
 * @property string $name
 * @property int $clock_offset_seconds
 * @property bool $is_owner
 */
final class Workspace extends Model
{
    public const ADVANCE_HOURS = [24, 48, 72];

    protected $table = 'workspaces';

    protected $guarded = [];

    protected $casts = ['clock_offset_seconds' => 'integer', 'is_owner' => 'boolean'];

    /** The single owner workspace, created on first use. */
    public static function owner(): self
    {
        return self::firstOrCreate(['is_owner' => true], ['name' => 'owner']);
    }

    /** Real (or given base) time plus this workspace's offset. */
    public function clock(?Clock $base = null): Clock
    {
        return new WorkspaceClock($base ?? new SystemClock(), (int) $this->clock_offset_seconds);
    }

    /** Time Machine (R9.4): add 24, 48 or 72 hours to this workspace's clock, atomically, and nothing else. */
    public function advance(int $hours): void
    {
        if (! in_array($hours, self::ADVANCE_HOURS, true)) {
            throw new InvalidArgumentException('The clock can be advanced by 24, 48 or 72 hours only.');
        }
        DB::table('workspaces')->where('id', $this->id)->update([
            'clock_offset_seconds' => DB::raw('clock_offset_seconds + '.($hours * 3600)),
        ]);
        $this->refresh();
    }
}
