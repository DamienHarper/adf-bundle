<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\DependencyInjection;

use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Status;
use DH\AdfBundle\Attribute\AsAdfRenderer;
use DH\AdfBundle\DependencyInjection\Compiler\RegisterRenderersCompilerPass;
use DH\AdfBundle\DHAdfBundle;
use DH\AdfBundle\Tests\App\Renderers;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

/**
 * @internal
 */
#[Small]
final class RegisterRenderersCompilerPassTest extends TestCase
{
    /**
     * @param array<string, string> ...$tags
     */
    #[DataProvider('provideInvalidRendererCases')]
    public function testInvalidRenderer(string $message, array ...$tags): void
    {
        $container = new ContainerBuilder();
        $renderer = $container->register('app.renderer', Renderers::class);

        foreach ($tags as $tag) {
            $renderer->addTag(RegisterRenderersCompilerPass::TAG, $tag);
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new RegisterRenderersCompilerPass()->process($container);
    }

    /**
     * @return iterable<string, list<array<string, string>|string>>
     */
    public static function provideInvalidRendererCases(): iterable
    {
        yield 'not an element' => ['which is not a class of node or of mark', ['element' => self::class, 'format' => 'html', 'method' => 'mention']];

        yield 'missing method' => ['has no method "__invoke()"', ['element' => Mention::class, 'format' => 'html', 'method' => '__invoke']];

        yield 'two renderers' => [
            'has two renderers for the format "html"',
            ['element' => Mention::class, 'format' => 'html', 'method' => 'mention'],
            ['element' => Mention::class, 'format' => 'html', 'method' => 'name'],
        ];
    }

    public function testMethodIsNotNamedOnAMethod(): void
    {
        $renderer = new class {
            #[AsAdfRenderer(Status::class, method: 'other')]
            public function status(): string
            {
                return '';
            }
        };
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());
        $bundle = new DHAdfBundle();
        $bundle->getContainerExtension()?->load([], $container);
        $container->register('app.renderer', $renderer::class)->setAutoconfigured(true);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot name a method');

        $container->compile();
    }
}
