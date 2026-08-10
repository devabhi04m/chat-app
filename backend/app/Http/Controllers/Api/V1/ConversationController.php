<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Conversation\StoreConversationRequest;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Conversation::class);

        $conversations = $request->user()
            ->conversations()
            ->with(['participants', 'latestMessage.user'])
            ->latest('updated_at')
            ->get();

        return ConversationResource::collection($conversations);
    }

    public function store(StoreConversationRequest $request)
    {
        $this->authorize('create', Conversation::class);

        $participantIds = collect($request->validated('participant_ids'))
            ->push($request->user()->id)
            ->unique()
            ->values();

        $conversation = Conversation::create([
            'name' => $request->validated('name'),
            'is_group' => $participantIds->count() > 2,
            'created_by' => $request->user()->id,
        ]);

        $conversation->participants()->attach($participantIds);

        return new ConversationResource($conversation->load('participants'));
    }

    public function show(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        return new ConversationResource($conversation->load(['participants', 'latestMessage.user']));
    }
}
