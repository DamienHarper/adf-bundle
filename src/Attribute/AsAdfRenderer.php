<?php

declare(strict_types=1);

namespace DH\AdfBundle\Attribute;

use DH\Adf\Node\Element;
use DH\AdfBundle\Exporter\Format;

/**
 * Makes a service, or one of its methods, replace the output of a class of nodes or of marks in the exporters of the
 * application: `(Node $node, string $content, ExporterInterface $exporter): string`.
 *
 * The result is written as is: escape the values of the document.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class AsAdfRenderer
{
    /**
     * @param class-string<Element> $element class of the node or of the mark
     * @param Format                $format  format the renderer writes
     * @param null|string           $method  method of the service, `__invoke` by default; not allowed on a method
     */
    public function __construct(
        public string $element,
        public Format $format = Format::Html,
        public ?string $method = null,
    ) {}
}
