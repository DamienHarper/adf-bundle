<?php

declare(strict_types=1);

namespace DH\AdfBundle\Doctrine;

use DH\Adf\Node\Block\Document;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;

/**
 * Stores a document in a JSON column.
 *
 * Doctrine compares the objects by identity: a document changed in place is not saved, set another one.
 */
class AdfType extends Type
{
    public const string NAME = 'adf';

    #[\Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getJsonTypeDeclarationSQL($column);
    }

    #[\Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        return $value instanceof Document ? $value->toJson() : throw InvalidType::new($value, static::NAME, ['null', Document::class]);
    }

    #[\Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Document
    {
        if (null === $value || '' === $value || $value instanceof Document) {
            return $value ?: null;
        }

        // a large JSON column can come as a stream
        $json = \is_resource($value) ? stream_get_contents($value) : $value;

        if (!\is_string($json)) {
            throw ValueNotConvertible::new($value, static::NAME);
        }

        try {
            return Document::fromJson($json);
        } catch (\InvalidArgumentException|\JsonException $exception) {
            throw ValueNotConvertible::new($value, static::NAME, $exception->getMessage(), $exception);
        }
    }
}
