<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\App\Entity;

use DH\Adf\Node\Block\Document;
use DH\AdfBundle\Doctrine\AdfType;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Issue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column(type: AdfType::NAME, nullable: true)]
    public ?Document $description = null;
}
