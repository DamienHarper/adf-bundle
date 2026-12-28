---
name: adf-bundle
description: "Use when a Symfony application shows, stores or edits rich texts of Jira Cloud or Confluence Cloud, in the Atlassian Document Format (ADF), with damienharper/adf-bundle 1.x: the Twig filters adf_to_html, adf_to_markdown and adf_to_text, the Doctrine type adf, the form type AdfType and its live preview, custom renderers and media URLs. To build or load documents in PHP, see the skill of damienharper/adf-tools."
---

# adf-bundle 1.x (damienharper/adf-bundle)

Symfony bundle (namespace `DH\AdfBundle`, configuration `dh_adf`) on top of `damienharper/adf-tools` 2.x (`DH\Adf`). PHP >=
8.4, Symfony 7.4 or 8. Documentation: https://github.com/DamienHarper/adf-bundle/tree/main/docs.

## Show

```twig
{{ issue.fields.description|adf_to_html }}
<link rel="stylesheet" href="{{ asset('bundles/dhadf/adf.css') }}">
```

- `adf_to_html`, `adf_to_markdown`, `adf_to_text` take a `Document`, a node, a JSON string, a decoded array or `null`.
- The HTML is already escaped: no `|raw`, no `|escape`, no sanitizer.

## Store

```php
#[ORM\Column(type: AdfType::NAME, nullable: true)] // DH\AdfBundle\Doctrine\AdfType, not the form type
private ?Document $description = null;
```

The type is registered by the bundle. A document changed in place is not saved: `clone` it, change the clone, set it.

## Write

```php
$builder->add('description', AdfType::class, ['format' => SourceFormat::Markdown]); // DH\AdfBundle\Form\AdfType
```

- The data is a `Document` or `null`, never a string. Markdown needs `league/commonmark`; the live preview is automatic with
  `symfony/ux-live-component`, without JavaScript.
- Markdown loses the mentions, the colors and the media of a document coming from Jira **once its text is changed**:
  `SourceFormat::Json` keeps everything.
- Inside a form which is a Live Component: `'preview' => false`.

## Customize

```php
final class MentionRenderer
{
    #[AsAdfRenderer(Mention::class)] // Format::Html by default, or Format::Markdown, Format::Text
    public function html(Mention $mention, string $content, ExporterInterface $exporter): string
    {
        return '<b>'.HtmlExporter::escape($mention->getText()).'</b>'; // escape the values: written as is
    }
}
```

- Images are left out by default: `dh_adf.media.include: true` for the external ones, `dh_adf.media.url_resolver` (a service
  implementing `MediaUrlResolverInterface`) for the ones hosted by Atlassian.
- `HtmlExporter`, `MarkdownExporter`, `PlainTextExporter`, `HtmlImporter` and `MarkdownImporter` of adf-tools are autowired:
  inject them rather than `new`, to have the options and the renderers of the application.
