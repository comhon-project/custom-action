<?php

namespace Comhon\CustomAction\Http\Controllers;

use Comhon\CustomAction\Catalogs\EventCatalog;
use Comhon\CustomAction\Contracts\CustomEventInterface;
use Comhon\CustomAction\Contracts\ExposeContextInterface;
use Comhon\CustomAction\Contracts\FakableInterface;
use Comhon\CustomAction\Contracts\HasTranslatableContextInterface;
use Comhon\CustomAction\Facades\CustomActionModelResolver;
use Comhon\CustomAction\Models\EventListener;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EventController extends Controller
{
    /**
     * Display a listing of events.
     */
    public function listEvents(EventCatalog $catalog): JsonResource
    {
        $this->authorize('view-any', CustomEventInterface::class);

        return new JsonResource($catalog->get());
    }

    /**
     * Display event schema.
     */
    public function showEventSchema(string $eventUniqueName): JsonResource
    {
        // same check as CustomActionModelResolver::isAllowedEvent(), the event class is needed below
        $eventClass = CustomActionModelResolver::getClass($eventUniqueName);
        if (! $eventClass || ! is_subclass_of($eventClass, CustomEventInterface::class)) {
            throw new NotFoundHttpException('not found');
        }

        $this->authorize('view-schema', [CustomEventInterface::class, $eventUniqueName]);

        $schema = [
            'context_schema' => is_subclass_of($eventClass, ExposeContextInterface::class)
                ? $eventClass::getContextSchema()
                : [],
            'translatable_context' => is_subclass_of($eventClass, HasTranslatableContextInterface::class)
                ? array_keys($eventClass::getTranslatableContext())
                : [],
            'allowed_actions' => collect($eventClass::getAllowedActions())->map(function ($class) {
                return CustomActionModelResolver::getUniqueName($class);
            })->values(),
            'fakable' => is_subclass_of($eventClass, FakableInterface::class),
        ];

        return new JsonResource($schema);
    }

    /**
     * Display event listeners.
     */
    public function listEventListeners(Request $request, string $eventUniqueName): AnonymousResourceCollection
    {
        if (! CustomActionModelResolver::isAllowedEvent($eventUniqueName)) {
            throw new NotFoundHttpException('not found');
        }

        $this->authorize('view-listeners', [CustomEventInterface::class, $eventUniqueName]);

        $query = EventListener::where('event', $eventUniqueName);

        $name = $request->input('name');
        if ($name !== null) {
            $query->where('name', 'LIKE', "%$name%");
        }

        return JsonResource::collection($query->paginate());
    }
}
