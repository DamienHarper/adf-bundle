<?php

declare(strict_types=1);

namespace DH\AdfBundle\Tests\App;

use DH\Adf\Node\Block\Document;
use DH\AdfBundle\Form\AdfType;
use DH\AdfBundle\Form\SourceFormat;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

final readonly class Controller
{
    public function __construct(private FormFactoryInterface $forms, private Environment $twig) {}

    #[Route('/form')]
    public function form(Request $request, #[MapQueryParameter] SourceFormat $format = SourceFormat::Markdown, #[MapQueryParameter] bool $empty = false, #[MapQueryParameter] bool $bootstrap = false): Response
    {
        $document = new Document()
            ->heading(2)->text('Release notes')->end()
            ->paragraph()->text('The ')->strong('live preview')->text(' of a field.')->end()
            ->panel('info')->paragraph()->text('Asked by ')->mention('42', '@Luke')->end()->end()
        ;
        $form = $this->forms->createNamedBuilder('issue', data: $empty ? [] : ['description' => $document])
            ->add('description', AdfType::class, ['format' => $format, 'required' => false])
            ->getForm()
            ->handleRequest($request)
        ;

        return new Response($this->twig->render('form.html.twig', [
            'form' => $form->createView(),
            'theme' => $bootstrap ? ['bootstrap_5_layout.html.twig'] : [],
            'data' => $form->isSubmitted() && $form->isValid() ? $form->get('description')->getData() : null,
        ]), $form->isSubmitted() && !$form->isValid() ? 422 : 200);
    }
}
