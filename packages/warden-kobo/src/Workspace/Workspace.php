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
 * @property string $kind owner, judge or live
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
        return self::firstOrCreate(['is_owner' => true], ['name' => 'owner', 'kind' => 'owner']);
    }

    /** The one live workspace of this database, created on first use (design 20.9). */
    public static function live(): self
    {
        $existing = self::where('kind', 'live')->first();
        if ($existing !== null) {
            return $existing;
        }
        DB::table('workspaces')->insertOrIgnore(['name' => 'live', 'kind' => 'live', 'created_at' => now(), 'updated_at' => now()]);

        return self::where('kind', 'live')->firstOrFail();
    }

    /** Real (or given base) time plus this workspace's offset. */
    public function clock(?Clock $base = null): Clock
    {
        // The live workspace always runs on the real clock (R26.4): its offset is never applied.
        return new WorkspaceClock($base ?? new SystemClock(), $this->kind === 'live' ? 0 : (int) $this->clock_offset_seconds);
    }

    /** Time Machine (R9.4): add 24, 48 or 72 hours to this workspace's clock, atomically, and nothing else. */
    public function advance(int $hours): void
    {
        if ($this->kind === 'live') {
            throw new \LogicException('The live workspace runs on the real clock and cannot be advanced.');
        }
        if (! in_array($hours, self::ADVANCE_HOURS, true)) {
            throw new InvalidArgumentException('The clock can be advanced by 24, 48 or 72 hours only.');
        }
        DB::table('workspaces')->where('id', $this->id)->update([
            'clock_offset_seconds' => DB::raw('clock_offset_seconds + '.($hours * 3600)),
        ]);
        $this->refresh();
    }
}
