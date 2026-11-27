<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One uploaded file on the app's disk, owned by the member who uploaded it (fix 4). */
final class MediaUpload extends Model
{
    protected $table = 'media_uploads';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['attached_at' => 'immutable_datetime', 'size_bytes' => 'integer'];
    }
}
