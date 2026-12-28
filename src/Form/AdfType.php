<?php

declare(strict_types=1);

namespace DH\AdfBundle\Form;

use DH\Adf\Node\Block\Document;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Event\PreSubmitEvent;
use Symfony\Component\Form\Event\SubmitEvent;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Field in which a document is written in Markdown, or in JSON, with a live preview when `symfony/ux-live-component` is
 * installed. Its data is a `Document`, or null when it is empty.
 *
 * @extends AbstractType<Document>
 */
final class AdfType extends AbstractType
{
    public function __construct(
        private readonly SourceConverter $converter,
        private readonly bool $hasPreview,
    ) {}

    /**
     * @param array{format: SourceFormat} $options
     */
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $format = $options['format'];
        $isUnchanged = false;

        $builder
            // before the transformer of TextareaType, which only knows strings
            ->addViewTransformer(new CallbackTransformer(
                fn (?Document $document): string => $document instanceof Document ? $this->converter->toSource($document, $format) : '',
                fn (?string $source): ?Document => $this->toDocument($source, $format),
            ), true)
            ->addEventListener(FormEvents::PRE_SUBMIT, static function (PreSubmitEvent $event) use (&$isUnchanged): void {
                $isUnchanged = self::normalize($event->getData()) === self::normalize($event->getForm()->getViewData());
            })
            // Markdown does not tell everything a document has, and Doctrine saves any other object: a document whose
            // text was not changed is kept as it was
            ->addEventListener(FormEvents::SUBMIT, static function (SubmitEvent $event) use (&$isUnchanged): void {
                if ($isUnchanged) {
                    $event->setData($event->getForm()->getNormData());
                }
            })
        ;
    }

    /**
     * @param array{format: SourceFormat, preview: bool} $options
     */
    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['adf_format'] = $options['format'];
        $view->vars['adf_preview'] = $options['preview'];
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                // the view data is the text of the document
                'data_class' => null,
                'format' => SourceFormat::Markdown,
                'preview' => $this->hasPreview,
                'invalid_message' => 'This value is not a valid ADF document.',
            ])
            ->setAllowedTypes('format', [SourceFormat::class, 'string'])
            ->setAllowedTypes('preview', 'bool')
            ->setNormalizer('format', static function (Options $options, SourceFormat|string $format): SourceFormat {
                $format = \is_string($format) ? SourceFormat::tryFrom($format) ?? throw new InvalidOptionsException(\sprintf('The option "format" with value "%s" is invalid. Accepted values are: "json", "markdown".', $format)) : $format;

                return SourceConverter::supports($format) ? $format : throw new \LogicException('The format "markdown" of a field needs CommonMark. Try running "composer require league/commonmark", or set the option "format" to "json".');
            })
            ->setNormalizer('preview', fn (Options $options, bool $preview): bool => !$preview || $this->hasPreview ? $preview : throw new \LogicException('The preview of a field needs Live Components. Try running "composer require symfony/ux-live-component".'))
        ;
    }

    #[\Override]
    public function getParent(): string
    {
        return TextareaType::class;
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'adf';
    }

    private function toDocument(?string $source, SourceFormat $format): ?Document
    {
        if (null === $source || '' === mb_trim($source)) {
            return null;
        }

        try {
            return $this->converter->toDocument($source, $format);
        } catch (\InvalidArgumentException|\JsonException $exception) {
            throw new TransformationFailedException($exception->getMessage(), previous: $exception);
        }
    }

    /**
     * A browser sends the line breaks of a field as CRLF, and the field is trimmed.
     */
    private static function normalize(mixed $source): string
    {
        return \is_string($source) ? mb_trim(str_replace(["\r\n", "\r"], "\n", $source)) : '';
    }
}
