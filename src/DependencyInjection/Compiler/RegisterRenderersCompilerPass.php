<?php

declare(strict_types=1);

namespace DH\AdfBundle\DependencyInjection\Compiler;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Node\Element;
use DH\AdfBundle\Attribute\AsAdfRenderer;
use DH\AdfBundle\Exporter\Format;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Gives the services with the attribute `#[AsAdfRenderer]` to the exporter of their format.
 */
final class RegisterRenderersCompilerPass implements CompilerPassInterface
{
    public const string TAG = 'dh_adf.renderer';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $renderers = [];
        $services = [];

        /** @var array<string, list<array{element: string, format: string, method: string}>> $tags */
        $tags = $container->findTaggedServiceIds(self::TAG);

        foreach ($tags as $id => $attributes) {
            foreach ($attributes as ['element' => $element, 'format' => $format, 'method' => $method]) {
                $class = $container->getParameterBag()->resolveValue($container->getDefinition($id)->getClass()) ?? $id;

                if (!is_subclass_of($element, Element::class)) {
                    throw new InvalidArgumentException(\sprintf('The renderer "%s" is for "%s", which is not a class of node or of mark.', $id, $element));
                }

                if (!\is_string($class) || !method_exists($class, $method)) {
                    throw new InvalidArgumentException(\sprintf('The renderer "%s" has no method "%s()".', $id, $method));
                }

                if (isset($services[$format][$element])) {
                    throw new InvalidArgumentException(\sprintf('"%s" has two renderers for the format "%s": "%s" and "%s".', $element, $format, $services[$format][$element], $id));
                }

                $services[$format][$element] = $id;
                $renderers[$format][$element] = self::closure($id, $method);
            }
        }

        foreach ([Format::Html->value => HtmlExporter::class, Format::Markdown->value => MarkdownExporter::class, Format::Text->value => PlainTextExporter::class] as $format => $exporter) {
            $container->getDefinition($exporter)->setArgument('$renderers', $renderers[$format] ?? []);
        }
    }

    /**
     * Returns the definition of the closure of a method of a service, for the arguments which only take closures.
     */
    public static function closure(string $id, string $method): Definition
    {
        return new Definition(\Closure::class)
            ->setFactory([\Closure::class, 'fromCallable'])
            ->setArguments([[new Reference($id), $method]])
        ;
    }
}
