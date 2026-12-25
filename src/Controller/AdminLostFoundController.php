<?php

namespace App\Controller;

use App\Entity\LostFoundItem;
use App\Form\LostFoundItemType;
use App\Repository\LostFoundRepository;
use App\Station\LostFoundPhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_STAFF')]
final class AdminLostFoundController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly EntityManagerInterface $entityManager,
        private readonly LostFoundRepository $items,
        private readonly LostFoundPhotoUploader $uploader,
    ) {
    }

    #[Route('/admin-panel/lost-and-found', name: 'admin_lost_found', methods: ['GET'])]
    public function index(): Response
    {
        return $this->adminView->render('admin/lost_found.html.twig', 'lost_found', [
            'items' => $this->items->findForAdmin(),
        ]);
    }

    #[Route('/admin-panel/lost-and-found/new', name: 'admin_lost_found_new', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        return $this->form($request, new LostFoundItem(), 'Add lost and found listing');
    }

    #[Route('/admin-panel/lost-and-found/{id}/edit', name: 'admin_lost_found_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, LostFoundItem $item): Response
    {
        return $this->form($request, $item, 'Edit lost and found listing');
    }

    #[Route('/admin-panel/lost-and-found/{id}/delete', name: 'admin_lost_found_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, LostFoundItem $item): Response
    {
        if (!$this->isCsrfTokenValid('delete-lost-found-'.$item->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid form token.');
        }

        $this->uploader->remove($item->getImagePath());
        $this->entityManager->remove($item);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('Removed "%s".', $item->adminTitle()));

        return $this->redirectToRoute('admin_lost_found');
    }

    private function form(Request $request, LostFoundItem $item, string $heading): Response
    {
        $form = $this->createForm(LostFoundItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $upload */
            $upload = $form->get('imageFile')->getData();
            if ($upload instanceof UploadedFile) {
                try {
                    $stored = $this->uploader->store($upload);
                } catch (FileException $exception) {
                    $form->get('imageFile')->addError(new FormError($exception->getMessage()));

                    $response = $this->adminView->render('admin/lost_found_form.html.twig', 'lost_found', [
                        'heading' => $heading,
                        'form' => $form->createView(),
                        'item' => $item,
                        'cancelPath' => $this->generateUrl('admin_lost_found'),
                    ]);
                    $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);

                    return $response;
                }

                $this->uploader->remove($item->getImagePath());
                $item->setImagePath($stored);
            }

            $this->entityManager->persist($item);
            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Saved "%s".', $item->adminTitle()));

            return $this->redirectToRoute('admin_lost_found');
        }

        $response = $this->adminView->render('admin/lost_found_form.html.twig', 'lost_found', [
            'heading' => $heading,
            'form' => $form->createView(),
            'item' => $item,
            'cancelPath' => $this->generateUrl('admin_lost_found'),
        ]);

        if ($form->isSubmitted() && !$form->isValid()) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $response;
    }
}
