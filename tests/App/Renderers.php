<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\App;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Mark\Underline;
use DH\AdfBundle\Attribute\AsAdfRenderer;
use DH\AdfBundle\Exporter\Format;

#[AsAdfRenderer(Underline::class, Format::Markdown, 'underline')]
final class Renderers
{
    #[AsAdfRenderer(Mention::class)]
    public function mention(Mention $mention): string
    {
        return \sprintf('<a href="/users/%s">%s</a>', rawurlencode($mention->getId()), HtmlExporter::escape($mention->getText()));
    }

    #[AsAdfRenderer(Mention::class, Format::Markdown)]
    #[AsAdfRenderer(Mention::class, Format::Text)]
    public function name(Mention $mention): string
    {
        return 'user '.$mention->getId();
    }

    public function underline(Underline $mark, string $content): string
    {
        return '_'.$content.'_';
    }
}
