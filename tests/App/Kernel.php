<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\App;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Importer\HtmlImporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\AdfBundle\DHAdfBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\LiveComponent\LiveComponentBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

/**
 * Application of the tests. Its environment `bare` only has the bundles the package requires.
 */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    #[\Override]
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();

        yield new TwigBundle();

        if ('bare' !== $this->environment) {
            yield new DoctrineBundle();

            yield new StimulusBundle();

            yield new TwigComponentBundle();

            yield new LiveComponentBundle();
        }

        yield new DHAdfBundle();
    }

    #[\Override]
    public function getProjectDir(): string
    {
        return __DIR__;
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'form' => ['enabled' => true, 'csrf_protection' => ['enabled' => false]],
            'translator' => ['default_path' => __DIR__.'/translations'],
            'default_locale' => 'en',
            'router' => ['utf8' => true],
        ]);
        $container->extension('twig', ['default_path' => __DIR__.'/templates', 'strict_variables' => true]);

        $container->services()->alias('test.form.factory', 'form.factory')->public();

        if ('bare' === $this->environment) {
            return;
        }

        $container->extension('framework', ['asset_mapper' => ['paths' => [__DIR__.'/assets']]]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);
        $container->extension('doctrine', [
            'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
            'orm' => ['mappings' => ['App' => ['type' => 'attribute', 'dir' => __DIR__.'/Entity', 'prefix' => __NAMESPACE__.'\Entity', 'is_bundle' => false]]],
        ]);
        $container->extension('dh_adf', [
            'media' => ['url_resolver' => MediaUrlResolver::class],
            'text' => ['include_link_urls' => true],
        ]);

        $services = $container->services()->defaults()->autowire()->autoconfigure();
        $services->set(MediaUrlResolver::class);
        $services->set(Renderers::class);

        // private services, which nothing else uses here
        foreach ([HtmlExporter::class, MarkdownExporter::class, PlainTextExporter::class, HtmlImporter::class, MarkdownImporter::class] as $class) {
            $services->alias('test.'.$class, $class)->public();
        }

        $services->set(Controller::class)->tag('controller.service_arguments');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        if ('bare' !== $this->environment) {
            $routes->import('@LiveComponentBundle/config/routes.php')->prefix('/_components');
            $routes->import(Controller::class, 'attribute');
        }
    }
}
