<?php

declare(strict_types=1);

namespace DH\AdfBundle\Exporter;

/**
 * Formats a document is exported to, each by its own exporter.
 */
enum Format: string
{
    case Html = 'html';
    case Markdown = 'markdown';
    case Text = 'text';
}
