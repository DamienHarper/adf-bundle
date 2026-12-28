<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\Twig;

use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Node;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * @internal
 */
#[Small]
final class AdfExtensionTest extends KernelTestCase
{
    private const string JSON = '{"version":1,"type":"doc","content":[{"type":"paragraph","content":[{"type":"text","text":"a < b","marks":[{"type":"strong"}]}]}]}';

    /**
     * @param null|array<array-key, mixed>|Node|string $document
     */
    #[DataProvider('provideFiltersCases')]
    public function testFilters(array|Node|string|null $document, string $html, string $markdown, string $text): void
    {
        $this->assertSame($html, self::render('{{ document|adf_to_html }}', $document));
        $this->assertSame($markdown, self::render('{{ document|adf_to_markdown|raw }}', $document));
        $this->assertSame($text, self::render('{{ document|adf_to_text|raw }}', $document));
    }

    /**
     * @return iterable<string, array{null|array<array-key, mixed>|Node|string, string, string, string}>
     */
    public static function provideFiltersCases(): iterable
    {
        $exported = ['<div class="adf-container"><p><strong>a &lt; b</strong></p></div>', '**a \< b**', 'a < b'];

        yield 'document' => [Document::fromJson(self::JSON), ...$exported];

        yield 'JSON' => [self::JSON, ...$exported];

        yield 'decoded JSON' => [json_decode(self::JSON, true), ...$exported];

        yield 'part of a document' => [Document::fromJson(self::JSON)->getContent()[0], '<p><strong>a &lt; b</strong></p>', '**a \< b**', 'a < b'];

        yield 'null' => [null, '', '', ''];

        yield 'empty string' => ['', '', '', ''];
    }

    public function testMarkdownAndTextAreEscapedInHtml(): void
    {
        $this->assertSame('**a \&lt; b**', self::render('{{ document|adf_to_markdown }}', self::JSON));
        $this->assertSame('a &lt; b', self::render('{{ document|adf_to_text }}', self::JSON));
    }

    public function testOptionsAndRenderers(): void
    {
        $document = new Document()
            ->paragraph()->mention('4/2', '@Luke & Leia')->text(' ')->underline('here')->text(' ')->link('docs', 'https://example.com')->end()
            ->mediaGroup()->media('1234', 'file', 'collection')->end()->end()
        ;

        $this->assertSame(
            '<div class="adf-container"><p><a href="/users/4%2F2">@Luke &amp; Leia</a> <u>here</u> <a href="https://example.com">docs</a></p>'
            .'<div class="adf-mediagroup"><img class="adf-media" src="/attachments/1234" alt=""></div></div>',
            self::render('{{ document|adf_to_html }}', $document),
        );
        $this->assertSame("user 4/2 _here_ [docs](https://example.com)\n\n![](/attachments/1234)", self::render('{{ document|adf_to_markdown|raw }}', $document));
        $this->assertStringStartsWith('user 4/2 here docs (https://example.com)', self::render('{{ document|adf_to_text|raw }}', $document));
    }

    /**
     * @param null|array<array-key, mixed>|Node|string $document
     */
    private static function render(string $template, array|Node|string|null $document): string
    {
        $twig = self::getContainer()->get('twig');
        Assert::assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate($template, 'test.html.twig')->render(['document' => $document]);
    }
}
