<?php

namespace App\Controller;

use App\Form\FacebookWatchSettingsType;
use App\Station\FacebookLiveLookup;
use App\Station\FacebookWatchSettings;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Cache\CacheInterface;

#[IsGranted('ROLE_STAFF')]
final class AdminLiveController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly FacebookWatchSettings $watchSettings,
        private readonly FacebookLiveLookup $facebookLive,
        private readonly CacheInterface $cache,
    ) {
    }

    #[Route('/admin-panel/live', name: 'admin_live', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $config = $this->watchSettings->read();
        $form = $this->createForm(FacebookWatchSettingsType::class, $config);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{url?: string|null} $data */
            $data = $form->getData();
            $url = trim((string) ($data['url'] ?? ''));
            if ('' !== $url && null === $this->watchSettings->permalinkFor($url)) {
                $form->get('url')->addError(new FormError('Paste a Facebook video link or a facebook.com/share/v/... link.'));
            } else {
                $this->watchSettings->save([
                    'enabled' => '' !== $url,
                    'url' => $url,
                    'label' => FacebookWatchSettings::DEFAULT_LABEL,
                ]);
                $this->cache->delete($this->facebookLive->cacheKey());
                $this->addFlash('success', '' === $url ? 'Using the automatic Embedvid player.' : 'Selected video saved. It replaces the automatic live player until you remove it.');

                return $this->redirectToRoute('admin_live');
            }
        }

        $response = $this->adminView->render('admin/live.html.twig', 'live', [
            'watchForm' => $form->createView(),
            'watchSettings' => $this->watchSettings->read(),
            'canClearManualLive' => $this->watchSettings->hasActiveManualEmbed(),
        ]);

        if ($form->isSubmitted() && !$form->isValid()) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $response;
    }

    #[Route('/admin-panel/live/clear', name: 'admin_live_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('clear-facebook-live', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid security token.');
        }

        $this->watchSettings->save([
            'enabled' => false,
            'url' => '',
            'label' => FacebookWatchSettings::DEFAULT_LABEL,
        ]);
        $this->cache->delete($this->facebookLive->cacheKey());
        $this->addFlash('success', 'Selected video removed. The homepage uses the automatic live player again.');

        return $this->redirectToRoute('admin_live');
    }
}