<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Services\Media\MediaStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `POST /api/v1/media` (multipart): one file for one purpose. A live video must say it came from the in-app live camera and
 * carry the GPS fix; both are kept as the phone's claim, never as proof.
 */
final class MediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $purpose = (string) $this->input('purpose');
        $live = $purpose === 'live_video';

        return [
            'purpose' => ['required', 'string', Rule::in(MediaStore::PURPOSES)],
            'file' => MediaStore::fileRules($purpose),
            'capture_source' => $live ? ['required', 'string', Rule::in([MediaStore::LIVE_CAPTURE_SOURCE])] : ['prohibited'],
            'lat' => $live ? ['required', 'numeric', 'between:-90,90'] : ['prohibited'],
            'lng' => $live ? ['required', 'numeric', 'between:-180,180'] : ['prohibited'],
        ];
    }
}
