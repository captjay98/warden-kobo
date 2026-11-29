<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The domain letting that links to a package `Deal`/`Warden` draft (design §3B). Its tenancy period and
 * `property_fingerprint` are what the double-letting guard reasons about.
 *
 * @property string $ref
 * @property string $property_fingerprint
 */
final class Letting extends Model
{
    protected $table = 'lettings';

    /** @var list<string> */
    protected $guarded = [];

    /** Answers read more than once while one response is built (null = not remembering). @var array<string, mixed>|null */
    private ?array $memo = null;

    /** Start remembering what is read about this letting. Stop with `endMemo()`: nothing here may outlive the view being built. */
    public function beginMemo(): void
    {
        $this->memo ??= [];
    }

    public function endMemo(): void
    {
        $this->memo = null;
    }

    public function refresh(): static
    {
        $this->memo = null;

        return parent::refresh();
    }

    /** Read-only views build one letting's JSON from many helpers; each asks the database once per view, not once per helper. */
    public function memoized(string $key, \Closure $read): mixed
    {
        if ($this->memo === null) {
            return $read();
        }

        return array_key_exists($key, $this->memo) ? $this->memo[$key] : $this->memo[$key] = $read();
    }

    /** Hand over an answer a batch read already fetched for many lettings at once; ignored when the letting is not remembering. */
    public function prime(string $key, mixed $value): void
    {
        if ($this->memo !== null) {
            $this->memo[$key] = $value;
        }
    }

    /** Has the landlord signed the deed (a `landlord_approvals` row exists)? */
    public function deedSigned(): bool
    {
        return (bool) $this->memoized('deed_signed', fn (): bool => \Illuminate\Support\Facades\DB::table('landlord_approvals')->where('letting_id', $this->id)->exists());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tenancy_start_date' => 'date',
            'tenancy_end_date' => 'date',
            'keys_ready_at' => 'datetime',
            'codes_revealed_at' => 'datetime',
            'tenant_keys_received_at' => 'datetime',
        ];
    }
}
