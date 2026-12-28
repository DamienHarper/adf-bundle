# adf-bundle [![Tweet](https://img.shields.io/twitter/url/http/shields.io.svg?style=social)](https://twitter.com/intent/tweet?text=Symfony%20bundle%20for%20the%20Atlassian%20Document%20Format.&url=https://github.com/DamienHarper/adf-bundle&hashtags=symfony-bundle)

[![Latest Stable Version](https://poser.pugx.org/damienharper/adf-bundle/v/stable)](https://packagist.org/packages/damienharper/adf-bundle)
[![adf-bundle CI](https://github.com/DamienHarper/adf-bundle/actions/workflows/ci-1.x.yml/badge.svg)](https://github.com/DamienHarper/adf-bundle/actions/workflows/ci-1.x.yml)
[![codecov](https://codecov.io/gh/DamienHarper/adf-bundle/branch/main/graph/badge.svg)](https://app.codecov.io/gh/DamienHarper/adf-bundle/branch/main)
[![License](https://poser.pugx.org/damienharper/adf-bundle/license)](https://packagist.org/packages/damienharper/adf-bundle)
[![Total Downloads](https://poser.pugx.org/damienharper/adf-bundle/downloads)](https://packagist.org/packages/damienharper/adf-bundle)

`adf-bundle` integrates [adf-tools](https://github.com/DamienHarper/adf-tools) into Symfony applications, to show, store and
write the rich texts of Jira Cloud and Confluence Cloud: documents in the Atlassian Document Format (ADF).

```twig
{{ issue.fields.description|adf_to_html }}
```

```php
use DH\Adf\Node\Block\Document;
use DH\AdfBundle\Doctrine\AdfType as AdfColumn;
use DH\AdfBundle\Form\AdfType;

#[ORM\Column(type: AdfColumn::NAME, nullable: true)]
private ?Document $description = null;

$builder->add('description', AdfType::class); // written in Markdown, with a live preview
```

- **Twig filters**: `adf_to_html`, `adf_to_markdown` and `adf_to_text`, on a document, its JSON or the decoded response of
  the API. The values are escaped.
- **Doctrine type** `adf`: a `Document` in a JSON column.
- **Form type** `AdfType`: a document written in Markdown or in JSON, with a live preview made with
  [Symfony UX](https://ux.symfony.com/live-component), without any JavaScript to write.
- **Stylesheet** for the exported HTML, light and dark, without build.
- **Services**: the exporters and the importers of adf-tools are autowired, with your options and your renderers.

Each part only needs the package it works with: nothing to configure when Doctrine, Form or Live Components is not
installed.


## Installation
```bash
composer require damienharper/adf-bundle
```

Symfony Flex enables the bundle. Without it, add it to `config/bundles.php`:

```php
return [
    // ...
    DH\AdfBundle\DHAdfBundle::class => ['all' => true],
];
```


## Documentation
- [Showing documents in Twig](docs/twig.md): filters and stylesheet
- [Storing documents with Doctrine](docs/doctrine.md)
- [Writing documents in a form](docs/forms.md): Markdown, JSON, live preview
- [Configuration](docs/configuration.md): options, media, custom renderers, services

The documents themselves (building, loading, nodes and marks) are described in the
[documentation of adf-tools](https://github.com/DamienHarper/adf-tools/tree/main/docs).

### Using an AI coding agent?

The package ships an [Agent Skill](https://agentskills.io) describing it, in `vendor/damienharper/adf-bundle/skills/` once
installed: [skills/adf-bundle/SKILL.md](skills/adf-bundle/SKILL.md).


## Version Information
| Version | Status                      | Requirements                                       |
|:--------|:----------------------------|:---------------------------------------------------|
| 1.x     | Active development :rocket: | PHP >= 8.4, Symfony 7.4 or >= 8.0, adf-tools >= 2.1 |

Changelog is available [here](https://github.com/DamienHarper/adf-bundle/releases).


## Contributing
`adf-bundle` is an open source project. Contributions made by the community are welcome.
Send us your ideas, code reviews, pull requests and feature requests to help us improve this project.

Do not forget to provide unit tests when contributing to this project.
See [CONTRIBUTING.md](CONTRIBUTING.md) for the commands.


## License
`adf-bundle` is free to use and is licensed under the [MIT license](http://www.opensource.org/licenses/mit-license.php)
