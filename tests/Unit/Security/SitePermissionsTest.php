<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Security;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use InvalidArgumentException;
use Masilia\Bundle\IbexaSeo\Security\IbexaSitePermissions;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteResource;
use Masilia\Contracts\IbexaSites\SiteStatus;
use PHPUnit\Framework\TestCase;

final class SitePermissionsTest extends TestCase
{
    public function testASiteTheRoleReachesIsAllowedAndAnotherIsNot(): void
    {
        $permissions = $this->permissions(['manage' => ['imal']]);

        self::assertTrue($permissions->can(SitePermissions::MANAGE, $this->site('imal')));
        self::assertFalse($permissions->can(SitePermissions::MANAGE, $this->site('mattcch')));
    }

    public function testManageIncludesView(): void
    {
        $permissions = $this->permissions(['manage' => ['imal']]);

        self::assertTrue($permissions->can(SitePermissions::VIEW, $this->site('imal')));
        self::assertFalse($permissions->can(SitePermissions::VIEW, $this->site('mattcch')));
    }

    public function testViewingDoesNotGiveTheRightToChange(): void
    {
        $permissions = $this->permissions(['view' => ['imal']]);

        self::assertTrue($permissions->can(SitePermissions::VIEW, $this->site('imal')));
        self::assertFalse($permissions->can(SitePermissions::MANAGE, $this->site('imal')));
    }

    public function testARoleWithoutTheLimitationReachesEverySite(): void
    {
        // Ibexa answers true for a policy that has no limitation, whatever the resource.
        $resolver = $this->createStub(PermissionResolver::class);
        $resolver->method('canUser')->willReturnCallback(static fn (string $module, string $function): bool => 'masilia_seo' === $module && 'manage' === $function);

        self::assertTrue((new IbexaSitePermissions($resolver))->can(SitePermissions::MANAGE, $this->site('anything')));
    }

    public function testAUserWithoutThePolicyIsRefused(): void
    {
        $resolver = $this->createStub(PermissionResolver::class);
        $resolver->method('canUser')->willReturn(false);
        $permissions = new IbexaSitePermissions($resolver);

        self::assertFalse($permissions->can(SitePermissions::VIEW, $this->site('imal')));
        self::assertFalse($permissions->can(SitePermissions::MANAGE, $this->site('imal')));
    }

    public function testAnotherModuleDoesNotCount(): void
    {
        $resolver = $this->createStub(PermissionResolver::class);
        $resolver->method('canUser')->willReturnCallback(static fn (string $module): bool => 'masilia_consent' === $module);

        self::assertFalse((new IbexaSitePermissions($resolver))->can(SitePermissions::MANAGE, $this->site('imal')));
    }

    public function testAnUnknownFunctionIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->permissions([])->can('delete', $this->site('imal'));
    }

    /**
     * @param array<string, list<string>> $grants function => identifiers of the sites the role reaches
     */
    private function permissions(array $grants): IbexaSitePermissions
    {
        $resolver = $this->createStub(PermissionResolver::class);
        $resolver->method('canUser')->willReturnCallback(
            static fn (string $module, string $function, object $object): bool => 'masilia_seo' === $module
                && $object instanceof SiteResource
                && \in_array($object->identifier, $grants[$function] ?? [], true),
        );

        return new IbexaSitePermissions($resolver);
    }

    private function site(string $identifier): Site
    {
        return new Site($identifier, $identifier, SiteStatus::Active, 2, 'standard', []);
    }
}
