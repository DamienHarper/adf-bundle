<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\Form;

use DH\Adf\Node\Block\Document;
use DH\AdfBundle\Form\AdfType;
use DH\AdfBundle\Form\SourceFormat;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

/**
 * @internal
 */
#[Small]
final class AdfTypeTest extends KernelTestCase
{
    #[DataProvider('provideSubmitCases')]
    public function testSubmit(string $format, string $source, ?Document $expected): void
    {
        $form = self::createForm(null, ['format' => $format]);
        $form->submit($source);

        $this->assertTrue($form->isValid(), (string) $form->getErrors());
        $this->assertSame($expected?->toJson(), $form->getData()?->toJson());
    }

    /**
     * @return iterable<string, array{string, string, null|Document}>
     */
    public static function provideSubmitCases(): iterable
    {
        $document = new Document()->paragraph()->text('Hello ')->strong('world')->end();

        yield 'Markdown' => ['markdown', 'Hello **world**', $document];

        yield 'line break in Markdown' => ['markdown', "one\r\ntwo", new Document()->paragraph()->text('one')->break()->text('two')->end()];

        // what the field writes for a panel is read back, although the line breaks are kept
        yield 'alert in Markdown' => ['markdown', "> [!WARNING]\n> careful", new Document()->panel('warning')->paragraph()->text('careful')->end()->end()];

        yield 'empty Markdown' => ['markdown', " \r\n", null];

        yield 'JSON' => ['json', $document->toJson(), $document];

        yield 'empty JSON' => ['json', '', null];
    }

    #[DataProvider('provideInvalidJsonCases')]
    public function testInvalidJson(string $source): void
    {
        $form = self::createForm(null, ['format' => SourceFormat::Json]);
        $form->submit($source);

        $this->assertFalse($form->isValid());
        $this->assertStringContainsString('This value is not a valid ADF document.', (string) $form->getErrors());
        $this->assertSame($source, $form->getViewData());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidJsonCases(): iterable
    {
        yield 'malformed' => ['{'];

        yield 'not a document' => ['{"type":"paragraph"}'];
    }

    #[DataProvider('provideFormatCases')]
    public function testUnchangedTextKeepsTheDocument(SourceFormat $format): void
    {
        // Markdown leaves out the color
        $document = Document::fromJson('{"version":1,"type":"doc","content":[{"type":"paragraph","content":[{"type":"text","text":"red","marks":[{"type":"textColor","attrs":{"color":"#ff0000"}}]}]},{"type":"rule"}]}');
        $form = self::createForm($document, ['format' => $format]);
        $source = $form->getViewData();
        $this->assertIsString($source);
        $form->submit(str_replace("\n", "\r\n", $source)."\r\n");

        $this->assertTrue($form->isValid(), (string) $form->getErrors());
        $this->assertSame($document, $form->getData());
    }

    #[DataProvider('provideFormatCases')]
    public function testChangedText(SourceFormat $format): void
    {
        $document = new Document()->paragraph()->text('before')->end();
        $form = self::createForm($document, ['format' => $format]);
        $source = $form->getViewData();
        $this->assertIsString($source);
        $form->submit(str_replace('before', 'after', $source));

        $this->assertSame(new Document()->paragraph()->text('after')->end()->toJson(), $form->getData()?->toJson());
    }

    /**
     * @return iterable<string, array{SourceFormat}>
     */
    public static function provideFormatCases(): iterable
    {
        foreach (SourceFormat::cases() as $format) {
            yield $format->value => [$format];
        }
    }

    public function testDocumentIsRemoved(): void
    {
        $form = self::createForm(new Document()->paragraph()->text('before')->end());
        $form->submit('');

        $this->assertNull($form->getData());
    }

    public function testUnknownFormat(): void
    {
        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('Accepted values are: "json", "markdown".');

        self::createForm(null, ['format' => 'html']);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return FormInterface<null|Document>
     */
    private static function createForm(?Document $document = null, array $options = []): FormInterface
    {
        $forms = self::getContainer()->get('form.factory');
        Assert::assertInstanceOf(FormFactoryInterface::class, $forms);

        return $forms->create(AdfType::class, $document, $options);
    }
}
