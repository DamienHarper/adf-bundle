<?php

declare(strict_types=1);

namespace DH\AdfBundle;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Importer\HtmlImporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\AdfBundle\Attribute\AsAdfRenderer;
use DH\AdfBundle\DependencyInjection\Compiler\RegisterRenderersCompilerPass;
use DH\AdfBundle\Doctrine\AdfJsonbType;
use DH\AdfBundle\Doctrine\AdfType as AdfDoctrineType;
use DH\AdfBundle\Form\AdfType;
use DH\AdfBundle\Form\SourceConverter;
use DH\AdfBundle\Twig\AdfExtension;
use DH\AdfBundle\Twig\AdfRuntime;
use DH\AdfBundle\Twig\Component\Preview;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\LiveComponentBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class DHAdfBundle extends AbstractBundle
{
    protected string $extensionAlias = 'dh_adf';

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('html')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('container_class')
                            ->info('Class of the <div> around a document, null for the content alone. The stylesheet of the bundle needs "adf-container".')
                            ->defaultValue('adf-container')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('text')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('include_link_urls')
                            ->info('Write the URL of a link after its text.')
                            ->defaultFalse()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('media')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('include')
                            ->info('Export the images to HTML and Markdown. They are when "url_resolver" is set.')
                            ->defaultFalse()
                        ->end()
                        ->scalarNode('url_resolver')
                            ->info('Service implementing MediaUrlResolverInterface, which gives the URL of the media hosted by Atlassian.')
                            ->defaultNull()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    #[\Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if (self::hasBundle($builder, DoctrineBundle::class)) {
            $builder->prependExtensionConfig('doctrine', ['dbal' => ['types' => [
                AdfDoctrineType::NAME => AdfDoctrineType::class,
                AdfJsonbType::NAME => AdfJsonbType::class,
            ]]]);
        }

        // without preview, the field is a textarea
        if (self::hasBundle($builder, TwigBundle::class) && self::hasBundle($builder, LiveComponentBundle::class)) {
            $builder->prependExtensionConfig('twig', ['form_themes' => ['@DHAdf/form/adf.html.twig']]);
        }
    }

    /**
     * @param array{html: array{container_class: null|string}, text: array{include_link_urls: bool}, media: array{include: bool, url_resolver: null|string}} $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $media = [
            '$includeMedia' => $config['media']['include'],
            '$mediaUrl' => null === $config['media']['url_resolver'] ? null : RegisterRenderersCompilerPass::closure($config['media']['url_resolver'], 'resolve'),
        ];

        // the compiler pass adds the renderers
        $services->set(HtmlExporter::class)->args(['$containerClass' => $config['html']['container_class'], ...$media]);
        $services->set(MarkdownExporter::class)->args($media);
        $services->set(PlainTextExporter::class)->args(['$includeLinkUrls' => $config['text']['include_link_urls']]);

        $services->set(HtmlImporter::class);

        if (class_exists(GithubFlavoredMarkdownConverter::class)) {
            $services->set(MarkdownImporter::class);
        }

        if (self::hasBundle($builder, TwigBundle::class)) {
            $services->set(AdfExtension::class)->tag('twig.extension');
            $services->set(AdfRuntime::class)
                ->args([service(HtmlExporter::class), service(MarkdownExporter::class), service(PlainTextExporter::class)])
                ->tag('twig.runtime')
            ;
        }

        $builder->registerAttributeForAutoconfiguration(AsAdfRenderer::class, self::tagRenderer(...));

        $hasPreview = self::hasBundle($builder, LiveComponentBundle::class);

        if (class_exists(AbstractType::class) || $hasPreview) {
            $services->set(SourceConverter::class);
        }

        if (class_exists(AbstractType::class)) {
            $services->set(AdfType::class)
                ->args([service(SourceConverter::class), $hasPreview])
                ->tag('form.type')
            ;
        }

        if ($hasPreview) {
            $services->set(Preview::class)
                ->args([service(SourceConverter::class), service(HtmlExporter::class)])
                ->tag('twig.component', array_filter(
                    new AsLiveComponent(Preview::NAME, '@DHAdf/components/Preview.html.twig')->serviceConfig(),
                    static fn (mixed $value): bool => null !== $value,
                ))
                ->tag('controller.service_arguments')
                ->share(false)
                ->public()
            ;
        }
    }

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new RegisterRenderersCompilerPass());
    }

    /**
     * @param \ReflectionClass<object>|\ReflectionMethod $reflector
     */
    private static function tagRenderer(ChildDefinition $definition, AsAdfRenderer $attribute, \ReflectionClass|\ReflectionMethod $reflector): void
    {
        if ($reflector instanceof \ReflectionMethod && null !== $attribute->method) {
            throw new InvalidArgumentException(\sprintf('The attribute #[AsAdfRenderer] of "%s::%s()" cannot name a method.', $reflector->class, $reflector->name));
        }

        $definition->addTag(RegisterRenderersCompilerPass::TAG, [
            'element' => $attribute->element,
            'format' => $attribute->format->value,
            'method' => $reflector instanceof \ReflectionMethod ? $reflector->name : $attribute->method ?? '__invoke',
        ]);
    }

    /**
     * @param class-string $class
     */
    private static function hasBundle(ContainerBuilder $builder, string $class): bool
    {
        return \in_array($class, (array) $builder->getParameter('kernel.bundles'), true);
    }
}
