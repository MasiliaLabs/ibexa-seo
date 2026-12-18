<?php

/**
 * NovaeZSEOBundle MetasStorage.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Lib\IbexaSeo\FieldType\Metas;

use Ibexa\Contracts\Core\FieldType\GatewayBasedStorage;
use Ibexa\Contracts\Core\FieldType\StorageGatewayInterface;
use LogicException;
use Ibexa\Contracts\Core\Persistence\Content\Field;
use Ibexa\Contracts\Core\Persistence\Content\VersionInfo;

class MetasStorage extends GatewayBasedStorage
{
    /**
     * Stores value for $field in an external data source.
     */
    public function storeFieldData(VersionInfo $versionInfo, Field $field, ?array $context = null): void
    {
        if (null === $field->value->externalData || [] === $field->value->externalData) {
            return;
        }

        $gateway = $this->metasGateway();
        if ([] !== $gateway->loadFieldData($versionInfo, $field)) {
            $gateway->deleteFieldData($versionInfo, [$field->id]);
        }

        $gateway->storeFieldData($versionInfo, $field);
    }

    /**
     * Populates $field value property based on the external data.
     */
    public function getFieldData(VersionInfo $versionInfo, Field $field, ?array $context = null): void
    {
        $this->metasGateway()->getFieldData($versionInfo, $field);
    }

    /**
     * Deletes field data for all $fieldIds in the version identified by
     * $versionInfo.
     */
    public function deleteFieldData(VersionInfo $versionInfo, array $fieldIds, ?array $context = null): bool
    {
        $this->metasGateway()->deleteFieldData($versionInfo, $fieldIds);

        return true;
    }

    /**
     * Checks if field type has external data to deal with.
     */
    public function hasFieldData(): bool
    {
        return true;
    }

    /**
     * Get index data for external data for search backend.
     */
    public function getIndexData(VersionInfo $versionInfo, Field $field, array $context): bool
    {
        return false;
    }

    private function metasGateway(): MetasStorage\Gateway
    {
        $gateway = $this->gateway;
        if (!$gateway instanceof MetasStorage\Gateway) {
            throw new LogicException(sprintf('The storage of the metas needs a %s, %s given.', MetasStorage\Gateway::class, StorageGatewayInterface::class));
        }

        return $gateway;
    }
}
