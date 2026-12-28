<?php

declare(strict_types=1);

namespace DH\AdfBundle\Form;

use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\Adf\Node\Block\Document;
use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Turns a document into the text of a form field, and back.
 *
 * @internal
 */
final class SourceConverter
{
    private readonly MarkdownExporter $markdownExporter;
    private ?MarkdownImporter $markdownImporter = null;

    public function __construct()
    {
        // not the exporter of the application: its text has to be read back, whatever its options and its renderers are
        $this->markdownExporter = new MarkdownExporter(includeMedia: true);
    }

    public static function supports(SourceFormat $format): bool
    {
        return SourceFormat::Markdown !== $format || class_exists(GithubFlavoredMarkdownConverter::class);
    }

    public function toSource(Document $document, SourceFormat $format): string
    {
        return match ($format) {
            SourceFormat::Json => json_encode($document, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            SourceFormat::Markdown => $this->markdownExporter->export($document),
        };
    }

    /**
     * @throws \InvalidArgumentException when the source is not a document
     * @throws \JsonException            when the source is not valid JSON
     */
    public function toDocument(string $source, SourceFormat $format): Document
    {
        return match ($format) {
            SourceFormat::Json => Document::fromJson($source),
            SourceFormat::Markdown => $this->getMarkdownImporter()->import($source),
        };
    }

    private function getMarkdownImporter(): MarkdownImporter
    {
        // what is typed on two lines in a form is expected on two lines, as in the comments of GitHub
        return $this->markdownImporter ??= new MarkdownImporter(new GithubFlavoredMarkdownConverter([
            'renderer' => ['soft_break' => "<br>\n"],
            'max_nesting_level' => 100,
            'max_delimiters_per_line' => 1_000,
        ]));
    }
}
