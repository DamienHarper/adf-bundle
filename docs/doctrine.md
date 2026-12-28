---
id: doctrine
title: Storing documents with Doctrine
description: "Map an ADF document to a JSON column with the Doctrine type adf."
---
# Storing documents with Doctrine

The type `adf` maps a `Document` to a JSON column. It is registered when DoctrineBundle is installed:

```php
use DH\Adf\Node\Block\Document;
use DH\AdfBundle\Doctrine\AdfType;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Issue
{
    #[ORM\Column(type: AdfType::NAME, nullable: true)]
    private ?Document $description = null;
}
```

A document is loaded as [`Document::fromJson()`](https://github.com/DamienHarper/adf-tools/blob/main/docs/loading.md) does:
the nodes and the marks the library does not know are kept, and saved again as they were.

## Changing a document

Doctrine compares objects by identity: **a document changed in place is not saved**. Give another one to the entity:

```php
$description = clone $issue->getDescription();
$description->paragraph()->text('One more paragraph')->end();
$issue->setDescription($description);
```

## Columns

The column is the JSON type of the platform: `JSON` on MySQL, MariaDB and PostgreSQL, a text on the others. The type
`adf_jsonb` (`AdfJsonbType::NAME`) makes it a `JSONB` one on PostgreSQL. It does not keep the order of the keys, which has no
meaning in a document.
