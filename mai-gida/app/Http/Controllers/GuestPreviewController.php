<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Preview\GuestPreviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

/** The `/l/{token}` guest preview (MG-R12.1): one lookup in the service, then the share page. */
final class GuestPreviewController extends Controller
{
    public function __construct(private readonly GuestPreviewService $previews) {}

    public function __invoke(string $token): View
    {
        $check = $this->previews->quoteCheck($token);

        return view('preview', [
            'check' => $check,
            'deed' => $check === null ? $this->previews->deed($token) : null,
        ]);
    }
}
