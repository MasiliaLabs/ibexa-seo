<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Security;

use Masilia\Bundle\IbexaSeo\DependencyInjection\Security\PolicyProvider\PolicyProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class PolicyFilesTest extends TestCase
{
    public function testTheLimitationsOfAFunctionAreAListOfIdentifiers(): void
    {
        // A map (`Site: ~`) gives an empty identifier and the role editor refuses the policy.
        $policies = Yaml::parseFile($this->config('policies_sites.yaml'));

        self::assertSame(['view' => ['Site'], 'manage' => ['Site']], $policies['masilia_seo']);
    }

    public function testWithoutTheRegistryOfSitesThereIsNoLimitationToNameTheFunctionsStillExist(): void
    {
        $policies = Yaml::parseFile($this->config('policies_plain.yaml'));

        self::assertSame(['view' => null, 'manage' => null], $policies['masilia_seo']);
    }

    public function testTheProviderGivesTheRedirectionPoliciesAndExactlyOneVariantOfTheSitePolicy(): void
    {
        $files = array_map(basename(...), (new PolicyProvider())->getFiles());

        self::assertSame('policies.yaml', $files[0]);
        self::assertCount(2, $files);
        self::assertContains($files[1], ['policies_sites.yaml', 'policies_plain.yaml']);
        foreach ((new PolicyProvider())->getFiles() as $file) {
            self::assertFileExists($file);
        }
    }

    private function config(string $file): string
    {
        return \dirname(__DIR__, 3).'/src/bundle/Resources/config/'.$file;
    }
}
