<?php

declare(strict_types=1);

namespace DH\AdfBundle\Form;

/**
 * Formats a document is written in, in a form.
 */
enum SourceFormat: string
{
    case Json = 'json';
    case Markdown = 'markdown';
}
