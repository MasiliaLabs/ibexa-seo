<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Support;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;

/**
 * A configuration resolver that answers from an array: the parameters of the `masilia_ibexa_seo` namespace and the others, by name.
 */
final readonly class ConfigResolverStub implements ConfigResolverInterface
{
    /**
     * @param array<string, mixed> $parameters
     */
    public function __construct(private array $parameters)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->parameters;
    }

    public function hasParameter(string $paramName, ?string $namespace = null, ?string $scope = null): bool
    {
        return \array_key_exists($paramName, $this->parameters);
    }

    public function getParameter(string $paramName, ?string $namespace = null, ?string $scope = null): mixed
    {
        if (!\array_key_exists($paramName, $this->parameters)) {
            throw new \OutOfBoundsException("No parameter $paramName");
        }

        return $this->parameters[$paramName];
    }

    public function getDefaultNamespace(): string
    {
        return 'ibexa.site_access.config';
    }

    public function setDefaultNamespace(string $defaultNamespace): void
    {
    }
}
