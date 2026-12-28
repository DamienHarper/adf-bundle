<?php

declare(strict_types=1);

namespace DH\AdfBundle\Exporter;

use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Inline\MediaInline;

/**
 * Gives the URL of the media hosted by Atlassian, which their document does not have. A service that implements it is set
 * in the option `dh_adf.media.url_resolver`.
 */
interface MediaUrlResolverInterface
{
    /**
     * Returns the URL of a media, or null to leave it out.
     *
     * The media comes from the document: check that the user can read it where its URL leads, not only here.
     */
    public function resolve(Media|MediaInline $media): ?string;
}
