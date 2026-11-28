<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\InviteAgentRequest;
use App\Services\Agents\AgentLinkService;
use App\Services\Agents\CarrierKinds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Landlord to agent links (R23.9): invite by phone, the agent's waiting invites, accept, and the landlord's agents. */
final class AgentController extends ApiController
{
    public function __construct(private readonly AgentLinkService $agents) {}

    public function invite(InviteAgentRequest $request): JsonResponse
    {
        $kind = (string) ($request->validated('kind') ?? CarrierKinds::AGENT);

        return $this->envelope(['invite_id' => $this->agents->invite($request->user(), (string) $request->validated('phone'), $kind), 'kind' => $kind], 201);
    }

    public function pending(Request $request): JsonResponse
    {
        return $this->envelope($this->agents->pendingFor($request->user()));
    }

    public function accept(Request $request, int $invite): JsonResponse
    {
        $this->agents->accept($request->user(), $invite);

        return $this->envelope(['accepted' => true]);
    }

    public function index(Request $request): JsonResponse
    {
        return $this->envelope($this->agents->agentsOf($request->user()));
    }
}
