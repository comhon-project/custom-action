<?php

namespace Comhon\CustomAction\Resolver;

use Comhon\CustomAction\Actions\Email\QueueAutomaticEmail;
use Comhon\CustomAction\Actions\Email\SendAutomaticEmail;
use Comhon\ModelResolverContract\ModelResolverInterface;

/**
 * A basic implementation of a model resolver
 */
class ModelResolver implements ModelResolverInterface
{
    /**
     * @var array<string, string>
     */
    private array $map = [
        'send-automatic-email' => SendAutomaticEmail::class,
        'queue-automatic-email' => QueueAutomaticEmail::class,
    ];

    /**
     * register model bindings and scopes
     *
     * @param  array<string, class-string>  $bindings
     */
    public function register(array $bindings, bool $reset = false): void
    {
        $this->map = $reset ? $bindings : array_merge($this->map, $bindings);
    }

    /**
     * Bind a unique name to a class.
     */
    public function bind(string $uniqueName, string $class): void
    {
        $this->map[$uniqueName] = $class;
    }

    /**
     * Get unique name according given class.
     */
    public function getUniqueName(string $class): ?string
    {
        return array_search($class, $this->map) ?: null;
    }

    /**
     * Get class according given unique name.
     */
    public function getClass(string $uniqueName): ?string
    {
        return $this->map[$uniqueName] ?? null;
    }
}
