<?php

namespace Comhon\CustomAction\Resolver;

use Comhon\CustomAction\Contracts\CustomActionInterface;
use Comhon\CustomAction\Contracts\CustomEventInterface;
use Comhon\ModelResolverContract\ModelResolverInterface;

/**
 * @method void bind(string $uniqueName, string $class)
 * @method ?string getUniqueName(string $class)
 * @method ?string getClass(string $uniqueName)
 */
class CustomActionModelResolver
{
    public function __construct(private ModelResolverInterface $resolver) {}

    /**
     * get model resolver instance
     */
    public function getResolver(): ModelResolverInterface
    {
        return $this->resolver;
    }

    /**
     * verify if model is instance of CustomActionInterface
     */
    public function isAllowedAction(string $uniqueName): bool
    {
        $class = $this->resolver->getClass($uniqueName);

        return $class !== null && is_subclass_of($class, CustomActionInterface::class);
    }

    /**
     * verify if model iss instance of CustomEventInterface
     */
    public function isAllowedEvent(string $uniqueName): bool
    {
        $class = $this->resolver->getClass($uniqueName);

        return $class !== null && is_subclass_of($class, CustomEventInterface::class);
    }

    /**
     * Dynamically call the model resolver instance.
     *
     * @param  string  $method
     * @param  array<mixed>  $parameters
     * @return mixed
     */
    public function __call($method, $parameters)
    {
        return $this->resolver->$method(...$parameters);
    }
}
