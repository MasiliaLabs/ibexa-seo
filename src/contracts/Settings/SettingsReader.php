<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Settings;

use InvalidArgumentException;

/**
 * What a SEO setting is for the current request: the value the current site set when it did, the YAML configuration otherwise.
 */
interface SettingsReader
{
    /**
     * @throws InvalidArgumentException when the key is not one of {@see SettingKey}
     */
    public function get(string $key): mixed;
}
