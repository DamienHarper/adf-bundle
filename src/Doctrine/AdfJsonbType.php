<?php

declare(strict_types=1);

namespace DH\AdfBundle\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;

/**
 * Stores a document in a JSONB column on PostgreSQL, in a JSON one on the other platforms.
 */
final class AdfJsonbType extends AdfType
{
    public const string NAME = 'adf_jsonb';

    #[\Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getJsonbTypeDeclarationSQL($column);
    }
}
