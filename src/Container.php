<?php
declare(strict_types=1);

namespace PrinsFrank\Container;

use Override;
use PrinsFrank\Container\Exception\InvalidArgumentException;
use PrinsFrank\Container\Exception\InvalidServiceProviderException;
use PrinsFrank\Container\Exception\MissingDefinitionException;
use PrinsFrank\Container\Exception\UnresolvableException;
use PrinsFrank\Container\Definition\DefinitionSet;
use PrinsFrank\Container\Resolver\ParameterResolver;
use PrinsFrank\Container\ServiceProvider\ContainerProvider;
use PrinsFrank\Container\ServiceProvider\ServiceProviderInterface;
use Psr\Container\ContainerInterface;

final class Container implements ContainerInterface {
    /** @var list<ServiceProviderInterface<*>> */
    private array $serviceProviders = [];
    private readonly DefinitionSet $resolvedSet;

    public function __construct(bool $allowSelfResolve = true, private readonly bool $autowire = true) {
        $this->resolvedSet = new DefinitionSet();
        if ($allowSelfResolve === true) {
            $this->addServiceProvider(new ContainerProvider());
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @throws UnresolvableException|InvalidServiceProviderException|MissingDefinitionException
     * @return T|null
     */
    #[Override]
    public function get(string $id): ?object {
        if (class_exists($id) === false && interface_exists($id) === false) {
            throw new InvalidArgumentException(sprintf('%s is not an existing class or interface', $id));
        }

        if ($this->resolvedSet->has($id)) {
            return $this->resolvedSet->get($id, $this);
        }

        foreach ($this->serviceProviders as $serviceProvider) {
            if ($serviceProvider->provides($id) === false) {
                continue;
            }

            /** @var ServiceProviderInterface<T> $serviceProvider */
            $serviceProvider->register($id, $this->resolvedSet, $this);
            if ($this->resolvedSet->has($id) === false) {
                throw new InvalidServiceProviderException(sprintf('Provider "%s" said it would provide "%s" but after registering it is not resolvable', $serviceProvider::class, $id));
            }

            return $this->resolvedSet->get($id, $this);
        }

        if ($this->autowire === true && class_exists($id) === true && interface_exists($id) === false) {
            return method_exists($id, '__construct') === false ? new $id() : new $id(...ParameterResolver::resolveParamsForMethod($id, '__construct', $this));
        }

        throw new UnresolvableException(sprintf('Id "%s" is not resolvable', $id));
    }

    /** @param class-string<object> $id */
    #[Override]
    public function has(string $id): bool {
        if (class_exists($id) === false && interface_exists($id) === false) {
            throw new InvalidArgumentException(sprintf('%s is not an existing class or interface', $id));
        }

        if ($this->resolvedSet->has($id)) {
            return true;
        }

        foreach ($this->serviceProviders as $serviceProvider) {
            if ($serviceProvider->provides($id)) {
                return true;
            }
        }

        if ($this->autowire === true && interface_exists($id) === false
            && (method_exists($id, '__construct') === false || ParameterResolver::canResolveParamsForMethod($id, '__construct', $this))) {
            return true;
        }

        return false;
    }

    /** @param ServiceProviderInterface<*> $serviceProvider */
    public function addServiceProvider(ServiceProviderInterface $serviceProvider): void {
        $this->serviceProviders[] = $serviceProvider;
    }

    /** @param ServiceProviderInterface<*> ... $serviceProviders */
    public function addServiceProviders(ServiceProviderInterface... $serviceProviders): void {
        foreach ($serviceProviders as $serviceProvider) {
            $this->addServiceProvider($serviceProvider);
        }
    }
}
