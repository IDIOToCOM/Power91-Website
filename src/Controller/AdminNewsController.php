<?php

namespace App\Controller;

use App\Entity\StationNews;
use App\Form\StationNewsType;
use App\Repository\StationNewsRepository;
use App\Station\StationNewsUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_STAFF')]
final class AdminNewsController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly EntityManagerInterface $entityManager,
        private readonly StationNewsRepository $news,
        private readonly StationNewsUploader $uploader,
    ) {
    }

    #[Route('/admin-panel/news', name: 'admin_news', methods: ['GET'])]
    public function index(): Response
    {
        return $this->adminView->render('admin/news.html.twig', 'news', [
            'items' => $this->news->findForAdmin(),
        ]);
    }

    #[Route('/admin-panel/news/new', name: 'admin_news_new', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $item = new StationNews();

        return $this->form($request, $item, 'Add station news', true);
    }

    #[Route('/admin-panel/news/{id}/edit', name: 'admin_news_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, StationNews $item): Response
    {
        return $this->form($request, $item, 'Edit station news', false);
    }

    #[Route('/admin-panel/news/{id}/delete', name: 'admin_news_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, StationNews $item): Response
    {
        if (!$this->isCsrfTokenValid('delete-news-'.$item->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid form token.');
        }

        $this->uploader->remove($item->getImagePath());
        $this->entityManager->remove($item);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('Removed "%s".', $item->getTitle()));

        return $this->redirectToRoute('admin_news');
    }

    private function form(Request $request, StationNews $item, string $heading, bool $imageRequired): Response
    {
        $form = $this->createForm(StationNewsType::class, $item, [
            'image_required' => $imageRequired,
            'tags_text' => $item->getTags(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $payload = $request->request->all($form->getName());
            $typedSlug = strtolower(trim((string) (is_array($payload) ? ($payload['slug'] ?? '') : '')));
            if ('' === $typedSlug) {
                $form->get('slug')->addError(new FormError('Enter a URL slug. The site will not create one for you.'));

                return $this->formResponse($form, $heading, $item, Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if ($this->slugTaken($typedSlug, $item)) {
                $form->get('slug')->addError(new FormError('That URL slug is already used by another story.'));

                return $this->formResponse($form, $heading, $item, Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $item->setSlug($typedSlug);

            $tagsText = trim((string) $form->get('tagsText')->getData());
            $tags = '' === $tagsText
                ? []
                : array_map(trim(...), explode(',', $tagsText));
            $item->setTags($tags);

            /** @var UploadedFile|null $upload */
            $upload = $form->get('imageFile')->getData();
            if ($upload instanceof UploadedFile) {
                try {
                    $stored = $this->uploader->store($upload);
                } catch (FileException $exception) {
                    $form->get('imageFile')->addError(new FormError($exception->getMessage()));

                    return $this->formResponse($form, $heading, $item, Response::HTTP_UNPROCESSABLE_ENTITY);
                }

                $this->uploader->remove($item->getImagePath());
                $item->setImagePath($stored);
            } elseif ($imageRequired && null === $item->getImagePath()) {
                $form->get('imageFile')->addError(new \Symfony\Component\Form\FormError('Upload a cover photo for this story.'));

                $response = $this->adminView->render('admin/news_form.html.twig', 'news', [
                    'heading' => $heading,
                    'form' => $form->createView(),
                    'item' => $item,
                    'cancelPath' => $this->generateUrl('admin_news'),
                ]);
                $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);

                return $response;
            }

            $this->entityManager->persist($item);
            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Saved "%s".', $item->getTitle()));

            return $this->redirectToRoute('admin_news');
        }

        return $this->formResponse($form, $heading, $item, $form->isSubmitted() && !$form->isValid() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK);
    }

    private function formResponse(FormInterface $form, string $heading, StationNews $item, int $status): Response
    {
        $response = $this->adminView->render('admin/news_form.html.twig', 'news', [
            'heading' => $heading,
            'form' => $form->createView(),
            'item' => $item,
            'cancelPath' => $this->generateUrl('admin_news'),
        ]);
        $response->setStatusCode($status);

        return $response;
    }

    private function slugTaken(string $slug, StationNews $item): bool
    {
        $existing = $this->news->findOneBy(['slug' => $slug]);

        return $existing instanceof StationNews && $existing->getId() !== $item->getId();
    }
}