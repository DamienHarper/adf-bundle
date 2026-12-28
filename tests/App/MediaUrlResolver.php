<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\App;

use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Inline\MediaInline;
use DH\AdfBundle\Exporter\MediaUrlResolverInterface;

final class MediaUrlResolver implements MediaUrlResolverInterface
{
    #[\Override]
    public function resolve(Media|MediaInline $media): string
    {
        return '/attachments/'.$media->getId();
    }
}
