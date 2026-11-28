<?php

namespace Comhon\CustomAction\Http\Controllers;

use Comhon\CustomAction\Facades\CustomActionModelResolver;
use Comhon\CustomAction\Models\EventListener;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EventListenerController extends Controller
{
    /**
     * Store event listener.
     */
    public function store(Request $request, string $eventUniqueName): JsonResource
    {
        if (! CustomActionModelResolver::isAllowedEvent($eventUniqueName)) {
            throw new NotFoundHttpException('not found');
        }
        $this->authorize('create', [EventListener::class, $eventUniqueName]);

        $validated = $this->validateEventListenerRequest($request);

        $eventListener = new EventListener($validated);
        $eventListener->event = $eventUniqueName;
        $eventListener->save();

        return new JsonResource($eventListener);
    }

    /**
     * Update event listener.
     */
    public function update(Request $request, EventListener $eventListener): JsonResource
    {
        $this->authorize('update', $eventListener);

        $validated = $this->validateEventListenerRequest($request);
        $eventListener->fill($validated);
        $eventListener->save();

        return new JsonResource($eventListener);
    }

    /**
     * Delete event listener.
     */
    public function destroy(EventListener $eventListener): Response
    {
        $this->authorize('delete', $eventListener);

        DB::transaction(function () use ($eventListener) {
            $eventListener->delete();
        });

        return response('', 204);
    }

    /**
     * Display event listener actions.
     */
    public function listEventListenerActions(Request $request, EventListener $eventListener): AnonymousResourceCollection
    {
        $this->authorize('view', $eventListener);

        $query = $eventListener->eventActions();

        $name = $request->input('name');
        if ($name !== null) {
            $query->where('name', 'LIKE', "%$name%");
        }

        return JsonResource::collection($query->paginate());
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEventListenerRequest(Request $request): array
    {
        return $request->validate([
            'scope' => 'array|nullable',
            'name' => 'required|string|max:63',
        ]);
    }
}
