# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

`adf-bundle` (namespace `DH\AdfBundle`, configuration `dh_adf`) integrates
[`damienharper/adf-tools`](https://github.com/DamienHarper/adf-tools) (namespace `DH\Adf`) into Symfony applications: Twig
filters, Doctrine type, form type with a live preview. Active development targets **1.x** on `main` (PHP ≥ 8.4, Symfony
^7.4 || ^8.0, PHPUnit 13). The documents themselves (nodes, marks, exporters, importers) belong to adf-tools: a change that
spans both lands there first.

## Commands

### Run tests locally
```bash
composer test                              # all tests, no coverage
composer test:coverage                     # with Xdebug coverage
vendor/bin/phpunit --filter=PreviewTest    # single test class
```

### Code quality
```bash
composer cs-fix      # fix style (php-cs-fixer)
composer cs-check    # dry-run style check
composer phpstan     # static analysis (level max)
composer rector      # automated refactorings (rector-check: dry run)
composer qa          # rector + cs-fix + phpstan
```

### Agent commands (token-efficient, silent output)
When running as an AI agent, use these variants instead: they suppress progress bars and verbose output while still
surfacing errors.
```bash
composer agent-cs-fix      # php-cs-fixer --quiet
composer agent-phpstan     # phpstan --no-progress
composer agent-rector      # rector --no-progress-bar
composer agent-test        # phpunit --no-progress
composer agent-qa          # agent-rector + agent-cs-fix + agent-phpstan
```

### Docker matrix (Makefile)
```bash
make tests php=8.5 sf=7.4          # PHPUnit in Docker (PHP 8.4–8.6, Symfony 7.4, 8.1, 8.2)
make qa                            # rector + cs-fix + phpstan in Docker
make help                          # all targets and options
```

### Git worktrees (Makefile)
Parallel work happens in worktrees under `.claude/worktrees/<name>/` (git-ignored), each with its own `vendor/` and
`tools/`: `make wt-create branch=feature/my-feature`, then `wt-qa`, `wt-test` and `wt-clean` with `wt=feature-my-feature`.

### GitHub Actions
In `.github/workflows/`, every action is pinned to a full commit SHA with its version in a comment (`@<sha> # v7.0.1`),
updated by Dependabot after a cooldown of 7 days (security fixes too: GitHub raises no alert for a SHA, update the pin by
hand when one is announced): never a tag nor a branch. The job "Build & Tests" is the check to require in the protection of
`main`: keep its name.

## Architecture

- `DHAdfBundle` extends `AbstractBundle`: configuration tree in `configure()`, services in `loadExtension()`. **Everything but
  adf-tools is optional** (Twig, Doctrine, Form, Live Components, CommonMark): a service is only registered when its package
  is there, and the package is in `require-dev`, `suggest` and `conflict`, not in `require`. The environment `bare` of the test
  application, without Doctrine nor Live Components, checks it.
- `Twig\AdfRuntime`: the filters. `Doctrine\AdfType` and `Doctrine\AdfJsonbType`: the types `adf` and `adf_jsonb`, registered by `prependExtension()`.
- `Form\AdfType` (view transformer) and `Twig\Component\Preview` (Live Component) share `Form\SourceConverter`, which has its
  own Markdown exporter and importer: the text of a field has to be read back, whatever the options and the renderers of the
  application are. The preview uses the `HtmlExporter` of the application.
- A document whose text is submitted unchanged stays the same object (`PRE_SUBMIT` and `SUBMIT` listeners): Markdown is lossy,
  and Doctrine saves any other object.
- `templates/form/adf.html.twig` renders the field with the theme of the application, then gives its HTML to the component as
  `field`, which is **not** a `LiveProp` (it is written raw: a request must not set it). A new rendering comes without the
  field, and `data-live-ignore` keeps the one of the page.
- `#[AsAdfRenderer]` services are tagged `dh_adf.renderer`; `RegisterRenderersCompilerPass` gives them to the exporters as
  closures.
- `public/adf.css` is written by hand, without build. Its rules use `:where()` to have no specificity: the order of the rules
  matters.

## Security

The documents come from the users of Jira or Confluence, and the source of the preview from any visitor: nothing of them is
written without `HtmlExporter`, which escapes the values and checks the URLs. `|raw` is only used on its result and on `field`.

## Testing conventions

- Tests mirror `src/` under `tests/`; the test application is `tests/App/Kernel.php`, configured in PHP.
- Every test class: `/** @internal */`, `#[Small]`, `final class …Test`, assertions through `$this->assert…()`.
- php-cs-fixer turns `assertEquals()` into `assertSame()`: compare the JSON of two documents.
- `tests/Docs/ConfigurationPageTest.php` compares the options of `docs/configuration.md` with the configuration tree.
- `skills/adf-bundle/SKILL.md` is for the coding agents of the applications: keep it in step with the docs.

## Tooling details

- **php-cs-fixer**, **phpstan**, and **rector** each have their own isolated Composer project under `tools/`. Never run
  them directly via `vendor/bin/`: use the `composer` scripts or the `tools/` paths.
- PHPStan runs at level max on `src/` with 100% type coverage.
- `composer.lock` is git-ignored; the Docker targets delete it before installing.
