---
id: twig
title: Showing documents in Twig
description: "Export ADF documents to HTML, Markdown or plain text in Twig templates, and style them."
---
# Showing documents in Twig

| Filter | Result |
|---|---|
| `adf_to_html` | HTML, not escaped again by Twig: the values of the document already are |
| `adf_to_markdown` | GitHub Flavored Markdown |
| `adf_to_text` | Text without any syntax |

They take a `Document`, a part of it (any node), its JSON as a string, or its decoded JSON as an array, as the APIs of Jira
and Confluence return it:

```twig
<article>{{ issue.fields.description|adf_to_html }}</article>

<meta name="description" content="{{ page.document|adf_to_text|u.truncate(160, '…') }}">
```

`null` and an empty string give an empty string: a field left empty in Jira is `null`. A value which is not a document throws
an exception.

The Markdown and the text are escaped by Twig in an HTML template, as any other string. In a template of another format,
such as a `.md.twig` or `.txt.twig` file, they are written as is.

## Stylesheet

The HTML has the elements of HTML, and classes starting with `adf-` for the rest: panels, statuses, mentions... The bundle
has a stylesheet for all of it:

```twig
<link rel="stylesheet" href="{{ asset('bundles/dhadf/adf.css') }}">
```

It works as is with AssetMapper, and with the files copied by `assets:install`. There is nothing to build.

- It also styles the elements that a CSS reset flattens, Preflight of Tailwind CSS included: titles, lists, links.
- Its rules have no specificity (`:where()`): any rule of your application on the same element wins.
- It follows the [`color-scheme`](https://developer.mozilla.org/en-US/docs/Web/CSS/color-scheme) of the page, light or dark.
- Its colors are variables, to set on the container:

```css
.adf-container {
    --adf-link: #7c3aed;
    --adf-info: #eef2ff;
}
```

The variables are `--adf-text`, `--adf-text-subtle`, `--adf-link`, `--adf-border`, `--adf-surface`, `--adf-info`,
`--adf-note`, `--adf-success`, `--adf-warning`, `--adf-error` and `--adf-radius`.
