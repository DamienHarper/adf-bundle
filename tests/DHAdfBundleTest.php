<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Importer\HtmlImporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\Adf\Node\Block\Document;
use DH\AdfBundle\DHAdfBundle;
use DH\AdfBundle\Form\AdfType;
use DH\AdfBundle\Form\SourceFormat;
use PHPUnit\Framework\Attributes\Small;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Twig\Environment;

/**
 * @internal
 */
#[Small]
final class DHAdfBundleTest extends KernelTestCase
{
    public function testServicesOfTheLibraryAreAutowirable(): void
    {
        foreach ([HtmlExporter::class, MarkdownExporter::class, PlainTextExporter::class, HtmlImporter::class, MarkdownImporter::class] as $class) {
            $this->assertInstanceOf($class, self::getContainer()->get('test.'.$class));
        }
    }

    public function testPathIsTheOneOfThePackage(): void
    {
        $this->assertSame(\dirname(__DIR__), new DHAdfBundle()->getPath());
    }

    /**
     * Without Doctrine nor Live Components, and with the default configuration.
     */
    public function testOptionalPackages(): void
    {
        self::bootKernel(['environment' => 'bare']);
        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);
        $forms = self::getContainer()->get('test.form.factory');
        $this->assertInstanceOf(FormFactoryInterface::class, $forms);

        $document = new Document()
            ->paragraph()->link('docs', 'https://example.com')->end()
            ->mediaGroup()->media('1234', 'file', 'collection')->end()->end()
        ;
        $form = $forms->create(AdfType::class, $document, ['format' => SourceFormat::Markdown]);

        $this->assertSame('docs', $twig->createTemplate('{{ document|adf_to_text }}')->render(['document' => $document]));
        $this->assertSame('<div class="adf-container"><p><a href="https://example.com">docs</a></p></div>', $twig->createTemplate('{{ document|adf_to_html }}')->render(['document' => $document]));
        $this->assertSame('<textarea id="adf" name="adf" required="required">[docs](https://example.com)</textarea>', $twig->createTemplate('{{ form_widget(form) }}')->render(['form' => $form->createView()]));
    }

    public function testPreviewNeedsLiveComponents(): void
    {
        self::bootKernel(['environment' => 'bare']);
        $forms = self::getContainer()->get('test.form.factory');
        $this->assertInstanceOf(FormFactoryInterface::class, $forms);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('composer require symfony/ux-live-component');

        $forms->create(AdfType::class, options: ['preview' => true]);
    }
}
