<?php

declare(strict_types=1);

namespace DH\AdfBundle\Twig;

use DH\Adf\Exporter\ExporterInterface;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Node;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * Exports, in the templates, a document or a part of it, its JSON or its decoded JSON.
 */
final readonly class AdfRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private ExporterInterface $htmlExporter,
        private ExporterInterface $markdownExporter,
        private ExporterInterface $textExporter,
    ) {}

    /**
     * @param null|array<array-key, mixed>|Node|string $document
     */
    public function toHtml(array|Node|string|null $document): string
    {
        return self::export($this->htmlExporter, $document);
    }

    /**
     * @param null|array<array-key, mixed>|Node|string $document
     */
    public function toMarkdown(array|Node|string|null $document): string
    {
        return self::export($this->markdownExporter, $document);
    }

    /**
     * @param null|array<array-key, mixed>|Node|string $document
     */
    public function toText(array|Node|string|null $document): string
    {
        return self::export($this->textExporter, $document);
    }

    /**
     * @param null|array<array-key, mixed>|Node|string $document
     */
    private static function export(ExporterInterface $exporter, array|Node|string|null $document): string
    {
        // the API of Jira returns null for an empty field
        if (\in_array($document, [null, '', []], true)) {
            return '';
        }

        return $exporter->export(match (true) {
            \is_string($document) => Document::fromJson($document),
            \is_array($document) => Document::load($document),
            default => $document,
        });
    }
}
