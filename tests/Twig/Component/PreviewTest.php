<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\Twig\Component;

use DH\AdfBundle\Form\SourceFormat;
use DH\AdfBundle\Twig\Component\Preview;
use PHPUnit\Framework\Attributes\Small;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/**
 * @internal
 */
#[Small]
final class PreviewTest extends WebTestCase
{
    use InteractsWithLiveComponents;

    public function testFieldAndPreviewAreRendered(): void
    {
        $crawler = self::createClient()->request('GET', '/form');

        $this->assertResponseIsSuccessful();
        $editor = $crawler->filter('form .adf-editor');
        $this->assertSame('live', $editor->attr('data-controller'));
        $field = $editor->filter('[data-live-ignore] textarea[name="issue[description]"]');
        $this->assertSame('debounce(300)|source', $field->attr('data-model'));
        $this->assertStringStartsWith('## Release notes', $field->text(normalizeWhitespace: false));
        $this->assertSame('Release notes', $editor->filter('.adf-editor-preview .adf-container h2')->text());
    }

    public function testFieldHasTheThemeOfTheApplication(): void
    {
        $crawler = self::createClient()->request('GET', '/form?bootstrap=1');

        $this->assertCount(1, $crawler->filter('.adf-editor textarea.form-control[data-model]'));
        $this->assertCount(1, $crawler->filter('.adf-editor-preview .adf-container'));
    }

    public function testPreviewAppliesTheRenderersOfTheApplication(): void
    {
        $crawler = self::createClient()->request('GET', '/form?format=json');

        $this->assertCount(1, $crawler->filter('.adf-editor-preview a[href="/users/42"]'));
    }

    public function testFormIsSubmitted(): void
    {
        $client = self::createClient();
        $client->request('GET', '/form?empty=1');
        $crawler = $client->submitForm('Save', ['issue[description]' => '# Title']);

        $this->assertSame('{"version":1,"type":"doc","content":[{"type":"heading","attrs":{"level":1},"content":[{"type":"text","text":"Title"}]}]}', $crawler->filter('#saved')->text());
    }

    public function testInvalidSourceIsKept(): void
    {
        $client = self::createClient();
        $client->request('GET', '/form?format=json');
        $crawler = $client->submitForm('Save', ['issue[description]' => '{"type":']);

        $this->assertResponseIsUnprocessable();
        $this->assertSame('{"type":', $crawler->filter('textarea')->text());
        $this->assertStringContainsString('This value is not a valid ADF document.', $crawler->filter('.adf-editor-error')->text());
    }

    public function testPreviewFollowsTheSource(): void
    {
        $component = $this->createLiveComponent(Preview::NAME, ['source' => 'before', 'format' => SourceFormat::Markdown, 'field' => '<textarea></textarea>', 'id' => 'field_adf']);
        $html = (string) $component->set('source', '**after** <script>alert(1)</script>')->render();

        $this->assertStringContainsString('<strong>after</strong>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<textarea>', $html);
        $this->assertStringContainsString('id="field_adf_field"', $html);
    }

    public function testPreviewTellsTheError(): void
    {
        $component = $this->createLiveComponent(Preview::NAME, ['format' => SourceFormat::Json, 'id' => 'field_adf']);

        $this->assertStringNotContainsString('adf-editor-error', (string) $component->render());
        $this->assertStringContainsString('adf-editor-error', (string) $component->set('source', '{"type":"paragraph"}')->render());
        $this->assertStringContainsString('<p>ok</p>', (string) $component->set('source', '{"version":1,"type":"doc","content":[{"type":"paragraph","content":[{"type":"text","text":"ok"}]}]}')->render());
    }
}
