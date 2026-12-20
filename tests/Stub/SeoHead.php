<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaBlocks;

// The contract of masilia/ibexa-blocks (>= 0.16), declared only when that package is not installed (it is an optional integration, and the
// release that has this contract is not what the tests install): the tests of the integration and PHPStan read it from here.
if (!interface_exists(SeoHead::class)) {
    interface SeoHead
    {
        public function render(?object $content = null): string;
    }
}
