<?php
declare(strict_types=1);

namespace PrinsFrank\Container\ServiceProvider;

use PrinsFrank\Container\Container;
use PrinsFrank\Container\Definition\DefinitionSet;

/** @template T of object */
interface ServiceProviderInterface {
    /**
     * @param class-string<object> $identifier
     * @phpstan-assert-if-true class-string<T> $identifier
     */
    public function provides(string $identifier): bool;

    /** @param class-string<T> $identifier */
    public function register(string $identifier, DefinitionSet $resolvedSet, Container $container): void;
}
