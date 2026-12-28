---
id: forms
title: Writing documents in a form
description: "A Symfony form type to write ADF documents in Markdown or in JSON, with a live preview made with Symfony UX."
---
# Writing documents in a form

`AdfType` is a textarea whose data is a `Document`, or `null` when it is empty:

```php
use DH\AdfBundle\Form\AdfType;

$builder->add('description', AdfType::class);
```

What is written becomes a document when the form is submitted, ready for the Doctrine type or for the API of Jira:

```php
$description = $form->get('description')->getData();

$client->request('POST', '/rest/api/3/issue', ['json' => ['fields' => ['description' => $description, /* ... */]]]);
```

| Option | Default | Description |
|---|---|---|
| `format` | `SourceFormat::Markdown` | What is written: `SourceFormat::Markdown` or `SourceFormat::Json`, or their value (`'markdown'`, `'json'`) |
| `preview` | `true` with Live Components | Shows the document next to the field while it is written |

The other options are the ones of `TextareaType`.

## Markdown

It needs CommonMark:

```bash
composer require league/commonmark
```

The syntax is the [GitHub one](https://github.github.com/gfm/): tables, task lists, alerts (`> [!NOTE]`, which are panels in
ADF)... A line break is kept, as in the comments of GitHub.

Markdown cannot tell everything a document has. When a document written elsewhere is edited, the mentions become text, and
the colors, the layouts or the files hosted by Atlassian are lost. **A document whose text was not changed in the form is
kept as it was**, with all of it. For documents coming from Jira or Confluence that have to keep everything, use the JSON
format, or show them without letting them be edited.

## JSON

`SourceFormat::Json` shows the JSON of the document, for administrators and developers. A JSON which is not a document is a
validation error of the field.

## Live preview

It needs [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html):

```bash
composer require symfony/ux-live-component
```

There is nothing else to do, nor any JavaScript to write: the field is a Live Component as soon as the package is installed.
Load the [stylesheet](twig.md#stylesheet) in the page to have the field and its preview side by side, and the preview styled.

- The field is rendered by the form theme of your application: `attr`, `row_attr` and the classes of your theme apply.
- The preview is exported by the `HtmlExporter` of your application, with its options and its [custom
  renderers](configuration.md#custom-renderers): what is shown is what your pages show.
- In a form which is itself a Live Component, set `preview` to `false`.

The preview is rendered on the server, by the route of the Live Components: anyone who can reach it can have a document
exported, theirs only. If your [renderers](configuration.md#custom-renderers) or your [media
resolver](configuration.md#media) read private data, check the access of the user there.
