<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\EventListener;

use Masilia\Bundle\IbexaSeo\EventListener\CsrfTokenSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class CsrfTokenSubscriberTest extends TestCase
{
    private function refused(string $method, string $route, ?string $token): bool
    {
        $manager = $this->createStub(CsrfTokenManagerInterface::class);
        $manager->method('isTokenValid')->willReturnCallback(static fn (CsrfToken $t): bool => 'rest' === $t->getId() && 'good' === $t->getValue());
        $request = Request::create('/seo/api/x', $method);
        $request->attributes->set('_route', $route);
        if (null !== $token) {
            $request->headers->set('X-CSRF-Token', $token);
        }
        $original = static fn (): Response => new Response('ran');
        $event = new ControllerEvent($this->createStub(HttpKernelInterface::class), $original, $request, HttpKernelInterface::MAIN_REQUEST);

        (new CsrfTokenSubscriber($manager, 'rest'))->onController($event);

        return $event->getController() !== $original;
    }

    public function testAWriteNeedsTheTokenOfTheAdmin(): void
    {
        self::assertTrue($this->refused('POST', 'masilia_seo_api_redirects_create', null));
        self::assertTrue($this->refused('PUT', 'masilia_seo_api_settings_put', 'bad'));
        self::assertTrue($this->refused('DELETE', 'masilia_seo_api_redirects_delete', ''));
        self::assertFalse($this->refused('POST', 'masilia_seo_api_redirects_import', 'good'));
    }

    public function testReadsAndOtherRoutesAreLeftAlone(): void
    {
        self::assertFalse($this->refused('GET', 'masilia_seo_api_check', null));
        self::assertFalse($this->refused('POST', 'some_other_route', null));
    }
}
