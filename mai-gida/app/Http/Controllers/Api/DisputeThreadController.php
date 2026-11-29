<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Disputes\DisputeThread;
use App\Services\Lettings\LettingLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The dispute thread over /api/v1: the parties and the granted resolver talk; a stranger gets "not found". */
final class DisputeThreadController extends ApiController
{
    public function __construct(private readonly DisputeThread $thread, private readonly LettingLookup $lookup) {}

    public function index(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forPartyOrResolver($request->user(), $ref);
        $query = $request->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);

        return $this->withNotice($this->thread->messages($request->user(), $letting, (int) ($query['page'] ?? 1), (int) ($query['per_page'] ?? 30)));
    }

    public function store(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forPartyOrResolver($request->user(), $ref);
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'attachments' => ['sometimes', 'array', 'max:'.(int) config('mai-gida.media.dispute_attachment.max_per_message')],
            'attachments.*' => ['string', 'max:200'],
        ]);

        $message = $this->thread->post($request->user(), $letting, (string) ($data['body'] ?? ''), array_values($data['attachments'] ?? []));

        return $this->withNotice(['message' => $message], 201);
    }

    /** @param  array<string, mixed>  $data */
    private function withNotice(array $data, int $status = 200): JsonResponse
    {
        $envelope = $this->envelope($data, $status);
        $payload = $envelope->getData(true);
        $payload['meta']['notice'] = DisputeThread::NOTICE;

        return response()->json($payload, $status);
    }
}
