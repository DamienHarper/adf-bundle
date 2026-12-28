<?php

declare(strict_types=1);

namespace DH\AdfBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class AdfExtension extends AbstractExtension
{
    #[\Override]
    public function getFilters(): array
    {
        return [
            // the exporter escapes the values of the document
            new TwigFilter('adf_to_html', [AdfRuntime::class, 'toHtml'], ['is_safe' => ['html']]),
            new TwigFilter('adf_to_markdown', [AdfRuntime::class, 'toMarkdown']),
            new TwigFilter('adf_to_text', [AdfRuntime::class, 'toText']),
        ];
    }
}
