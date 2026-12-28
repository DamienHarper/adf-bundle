---
id: configuration
title: Configuration
description: "Options of adf-bundle, URL of the media, custom renderers of the nodes and marks, and autowired services."
---
# Configuration

The bundle works without configuration. These are its options, with their default value:

```yaml
# config/packages/dh_adf.yaml
dh_adf:
    html:
        container_class: adf-container # class of the <div> around a document, null for the content alone
    text:
        include_link_urls: false       # writes the URL of a link after its text
    media:
        include: false                 # exports the images to HTML and Markdown
        url_resolver: null             # service giving the URL of the media hosted by Atlassian
```

The [stylesheet](twig.md#stylesheet) needs the class `adf-container`.

## Media

The images are left out by default. `include: true` exports the ones that have a URL, the external ones.

The others are hosted by Atlassian, and the document only has their identifier. A service gives their URL, for example the
one of a controller which downloads the attachment through the API:

```php
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Inline\MediaInline;
use DH\AdfBundle\Exporter\MediaUrlResolverInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class AttachmentUrlResolver implements MediaUrlResolverInterface
{
    public function __construct(private UrlGeneratorInterface $urls) {}

    public function resolve(Media|MediaInline $media): ?string
    {
        return $this->urls->generate('attachment', ['id' => $media->getId()]);
    }
}
```

```yaml
dh_adf:
    media:
        url_resolver: App\Adf\AttachmentUrlResolver
```

The identifier comes from the document: check in the controller that the user can read the attachment.

## Custom renderers

A renderer replaces the output of a class of nodes or of marks. It is a service with the attribute `#[AsAdfRenderer]`, on
the class or on its methods:

```php
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Node\Inline\Mention;
use DH\AdfBundle\Attribute\AsAdfRenderer;
use DH\AdfBundle\Exporter\Format;

final readonly class MentionRenderer
{
    public function __construct(private UserRepository $users) {}

    #[AsAdfRenderer(Mention::class)]
    public function html(Mention $mention): string
    {
        return sprintf('<a href="/users/%s">%s</a>', rawurlencode($mention->getId()), HtmlExporter::escape($this->name($mention)));
    }

    #[AsAdfRenderer(Mention::class, Format::Text)]
    public function name(Mention $mention): string
    {
        return $this->users->findName($mention->getId()) ?? '@'.$mention->getId();
    }
}
```

The formats are `Format::Html`, the default one, `Format::Markdown` and `Format::Text`. A renderer receives the element, its
content already exported, and the exporter: `(Node $node, string $content, ExporterInterface $exporter): string`.

The result is written as is: **escape the values of the document**, with `HtmlExporter::escape()` for HTML.

## Services

The classes of adf-tools are services, autowired by their class, with the options and the renderers above:

- `DH\Adf\Exporter\HtmlExporter`, `DH\Adf\Exporter\MarkdownExporter` and `DH\Adf\Exporter\PlainTextExporter`
- `DH\Adf\Importer\HtmlImporter`, and `DH\Adf\Importer\MarkdownImporter` when `league/commonmark` is installed

```php
use DH\Adf\Exporter\PlainTextExporter;

final readonly class IssueIndexer
{
    public function __construct(private PlainTextExporter $exporter) {}
}
```
