<?php

namespace App\Controller;

use App\Entity\ContactInquiry;
use App\Repository\ContactInquiryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_STAFF')]
final class AdminInquiryController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly ContactInquiryRepository $inquiries,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/admin-panel/inquiries', name: 'admin_inquiries', methods: ['GET'])]
    public function index(): Response
    {
        return $this->adminView->render('admin/inquiries.html.twig', 'inquiries', [
            'inquiries' => $this->inquiries->findAllNewestFirst(),
        ]);
    }

    #[Route('/admin-panel/inquiries/{id}/delete', name: 'admin_inquiry_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, ContactInquiry $inquiry): Response
    {
        if (!$this->isCsrfTokenValid('delete-inquiry-'.$inquiry->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid form token.');
        }

        $name = $inquiry->getName();
        $this->entityManager->remove($inquiry);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('Removed the inquiry from %s.', $name));

        return $this->redirectToRoute('admin_inquiries');
    }
}
