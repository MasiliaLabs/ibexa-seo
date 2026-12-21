<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Twig;

use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Core\MVC\Symfony\Locale\LocaleConverterInterface;
use Masilia\Bundle\IbexaSeo\Twig\IbexaSeoExtension;
use Masilia\Contracts\IbexaSeo\CustomFallbackInterface;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use Masilia\IbexaSeo\Tests\Unit\Support\ConfigResolverStub;
use Masilia\Lib\IbexaSeo\MetaNameSchema;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class CustomFallbackPerScopeTest extends TestCase
{
    public function testTheServiceOfTheCurrentScopeIsUsed(): void
    {
        self::assertSame('site', $this->content(['custom_fallback_service' => 'site']));
    }

    public function testAScopeWithoutServiceUsesTheDefaultOne(): void
    {
        self::assertSame('dummy', $this->content([]));
        self::assertSame('dummy', $this->content(['custom_fallback_service' => '~']));
    }

    public function testAnUnknownServiceFallsBackToTheDefaultOne(): void
    {
        self::assertSame('dummy', $this->content(['custom_fallback_service' => 'nope']));
    }

    /** @param array<string, mixed> $parameters */
    private function content(array $parameters): string
    {
        $extension = new IbexaSeoExtension($this->createStub(Repository::class), $this->createStub(MetaNameSchema::class), new ConfigResolverStub($parameters), $this->createStub(LocaleConverterInterface::class), ArraySiteSettings::resolver([]));
        $extension->setCustomFallbackService($this->fallback('dummy'));
        $extension->setCustomFallbackServices(new ServiceLocator(['site' => fn () => $this->fallback('site')]));

        return $extension->getFallbackedMetaContent($this->createStub(ContentInfo::class), 'title');
    }

    private function fallback(string $answer): CustomFallbackInterface
    {
        return new readonly class($answer) implements CustomFallbackInterface {
            public function __construct(private string $answer)
            {
            }

            public function getMetaContent($metaName, ContentInfo $contentInfo)
            {
                return $this->answer;
            }
        };
    }
}
