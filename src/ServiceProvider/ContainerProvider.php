<?php declare(strict_types=1);

namespace PrinsFrank\Container\ServiceProvider;

use Override;
use PrinsFrank\Container\Container;
use PrinsFrank\Container\Definition\DefinitionSet;
use PrinsFrank\Container\Definition\Item\Singleton;
use PrinsFrank\Container\Exception\InvalidArgumentException;

/** @implements ServiceProviderInterface<Container> */
final class ContainerProvider implements ServiceProviderInterface {
    #[Override]
    public function provides(string $identifier): bool {
        return $identifier === Container::class;
    }

    /** @throws InvalidArgumentException */
    #[Override]
    public function register(string $identifier, DefinitionSet $resolvedSet, Container $container): void {
        $resolvedSet->add(
            new Singleton(
                $identifier,
                fn () => $container
            )
        );
    }
}
