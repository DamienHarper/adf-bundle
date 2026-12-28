<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\Doctrine;

use DH\Adf\Node\Block\Document;
use DH\AdfBundle\Doctrine\AdfJsonbType;
use DH\AdfBundle\Doctrine\AdfType;
use DH\AdfBundle\Tests\App\Entity\Issue;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 */
#[Small]
final class AdfTypeTest extends KernelTestCase
{
    public function testDocumentIsSavedAndLoaded(): void
    {
        $manager = self::getContainer()->get('doctrine.orm.entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $manager);
        new SchemaTool($manager)->createSchema([$manager->getClassMetadata(Issue::class)]);

        $issue = new Issue();
        $issue->description = new Document()->paragraph()->text('Été')->end();
        $empty = new Issue();
        $manager->persist($issue);
        $manager->persist($empty);
        $manager->flush();
        $manager->clear();

        $loaded = $manager->find(Issue::class, $issue->id);
        $this->assertInstanceOf(Issue::class, $loaded);
        $this->assertSame($issue->description->toJson(), $loaded->description?->toJson());
        $this->assertNull($manager->find(Issue::class, $empty->id)?->description);
    }

    public function testEmptyObjectsAreKept(): void
    {
        $json = '{"version":1,"type":"doc","content":[{"type":"extension","attrs":{"extensionKey":"k","extensionType":"t","parameters":{}}}]}';
        $platform = new SQLitePlatform();
        $type = new AdfType();

        $this->assertJsonStringEqualsJsonString($json, (string) $type->convertToDatabaseValue($type->convertToPHPValue($json, $platform), $platform));
    }

    public function testStreamIsRead(): void
    {
        $stream = fopen('php://memory', 'w+');
        $this->assertIsResource($stream);
        fwrite($stream, '{"version":1,"type":"doc","content":[]}');
        rewind($stream);

        $this->assertSame(new Document()->toJson(), new AdfType()->convertToPHPValue($stream, new SQLitePlatform())?->toJson());
    }

    public function testColumnIsJson(): void
    {
        // the connection registers the types
        self::getContainer()->get('doctrine.dbal.default_connection');

        $this->assertSame('JSON', new AdfType()->getSQLDeclaration([], new PostgreSQLPlatform()));
        $this->assertSame('JSONB', new AdfJsonbType()->getSQLDeclaration([], new PostgreSQLPlatform()));
        $this->assertInstanceOf(AdfJsonbType::class, Type::getType(AdfJsonbType::NAME));
    }

    public function testOnlyDocumentsAreSaved(): void
    {
        $this->expectException(InvalidType::class);

        new AdfType()->convertToDatabaseValue('{"version":1,"type":"doc","content":[]}', new SQLitePlatform());
    }

    #[DataProvider('provideInvalidValueCases')]
    public function testInvalidValue(mixed $value): void
    {
        $this->expectException(ConversionException::class);

        new AdfType()->convertToPHPValue($value, new SQLitePlatform());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideInvalidValueCases(): iterable
    {
        yield 'malformed JSON' => ['{'];

        yield 'another JSON' => ['{"type":"paragraph"}'];

        yield 'not a string' => [12];
    }
}
