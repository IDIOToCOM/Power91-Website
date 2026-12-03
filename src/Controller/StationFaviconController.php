<?php

namespace App\Controller;

use App\Station\StationLogo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class StationFaviconController extends AbstractController
{
    public function __construct(
        private readonly StationLogo $logo,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    #[Route('/favicon.svg', name: 'station_favicon', methods: ['GET'])]
    public function favicon(): Response
    {
        $relativePath = $this->logo->path();
        $fullPath = $this->projectDir.'/public/'.$relativePath;
        if (!is_file($fullPath)) {
            throw new NotFoundHttpException('Logo file missing.');
        }

        $mime = $this->mimeFor($relativePath);
        $encoded = base64_encode((string) file_get_contents($fullPath));

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" fill="#ffffff" rx="5"/><image href="data:%s;base64,%s" x="3" y="3" width="26" height="26" preserveAspectRatio="xMidYMid meet"/></svg>',
            $mime,
            $encoded,
        );

        return new Response($svg, Response::HTTP_OK, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function mimeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }
}