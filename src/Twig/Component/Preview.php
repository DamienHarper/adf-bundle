<?php

declare(strict_types=1);

namespace DH\AdfBundle\Twig\Component;

use DH\Adf\Exporter\HtmlExporter;
use DH\AdfBundle\Form\SourceConverter;
use DH\AdfBundle\Form\SourceFormat;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Field of a form and the preview of the document written in it, rendered by the theme of `AdfType`.
 *
 * @internal
 */
final class Preview
{
    use DefaultActionTrait;

    public const string NAME = 'DhAdf:Preview';

    #[LiveProp(writable: true)]
    public string $source = '';

    #[LiveProp]
    public SourceFormat $format = SourceFormat::Markdown;

    /**
     * HTML of the field, as rendered by the form theme. It is not a LiveProp, so that a request cannot set it: the
     * browser keeps the field it has.
     */
    public string $field = '';

    private ?string $error = null;

    public function __construct(
        private readonly SourceConverter $converter,
        private readonly HtmlExporter $exporter,
    ) {}

    /**
     * Returns the HTML of the document, or null when there is none to show.
     */
    public function getHtml(): ?string
    {
        $this->error = null;

        if ('' === mb_trim($this->source)) {
            return null;
        }

        try {
            return $this->exporter->export($this->converter->toDocument($this->source, $this->format));
        } catch (\InvalidArgumentException|\JsonException $exception) {
            $this->error = $exception->getMessage();

            return null;
        }
    }

    public function getError(): ?string
    {
        return $this->error;
    }
}
