<?php

namespace App\Controller;

use App\Station\StationLogo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_STAFF')]
final class AdminLogoController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly StationLogo $logo,
    ) {
    }

    #[Route('/admin-panel/logo', name: 'admin_logo', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('station_logo', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid form token.');
            }

            if ($request->request->getBoolean('reset')) {
                $this->logo->reset();
                $this->addFlash('success', 'Logo restored.');

                return $this->redirectToRoute('admin_logo');
            }

            $upload = $request->files->get('logo');
            if (!$upload instanceof UploadedFile || !$upload->isValid()) {
                $this->addFlash('error', 'Choose a logo image first.');

                return $this->redirectToRoute('admin_logo');
            }

            try {
                $this->logo->store($upload);
            } catch (FileException $exception) {
                $this->addFlash('error', $exception->getMessage());

                return $this->redirectToRoute('admin_logo');
            }

            $this->addFlash('success', 'Logo updated on the site and in the browser tab.');

            return $this->redirectToRoute('admin_logo');
        }

        return $this->adminView->render('admin/logo.html.twig', 'logo', [
            'logoPath' => $this->logo->path(),
            'logoIsCustom' => $this->logo->isCustom(),
        ]);
    }
}
