<?php

namespace App\Controller;

use App\Station\FacebookLiveStream;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class FacebookLiveStreamController extends AbstractController
{
    public function __construct(
        private readonly FacebookLiveStream $liveStream,
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    #[Route('/facebook-live-stream/{videoId}/manifest', name: 'facebook_live_stream_manifest', methods: ['GET'], requirements: ['videoId' => '\d+'])]
    public function manifest(string $videoId): Response
    {
        $manifest = $this->liveStream->rewrittenManifest($videoId);
        if (null === $manifest) {
            throw $this->createNotFoundException('No live stream is available.');
        }

        return new Response($manifest, 200, [
            'Content-Type' => 'application/dash+xml',
            'Cache-Control' => 'no-store',
        ]);
    }

    #[Route('/facebook-live-stream/{videoId}/file', name: 'facebook_live_stream_file', methods: ['GET'], requirements: ['videoId' => '\d+'])]
    public function segment(string $videoId, Request $request): Response
    {
        $source = $this->liveStream->allowedSegment($request->query->get('u'));
        if (null === $source || null === $this->liveStream->manifestUrl($videoId)) {
            throw $this->createNotFoundException('No live stream segment is available.');
        }

        set_time_limit(0);

        $headers = ['User-Agent' => 'Mozilla/5.0'];
        $range = $request->headers->get('Range');
        if (\is_string($range) && '' !== $range) {
            $headers['Range'] = $range;
        }

        $remote = $this->httpClient->request('GET', $source, [
            'headers' => $headers,
            'timeout' => 15,
            'max_duration' => 20,
        ]);

        $response = new Response($remote->getContent(false), $remote->getStatusCode());
        $remoteHeaders = $remote->getHeaders(false);
        foreach (['content-type', 'content-length', 'content-range', 'accept-ranges'] as $name) {
            $value = $remoteHeaders[$name][0] ?? null;
            if (\is_string($value) && '' !== $value) {
                $response->headers->set($name, $value);
            }
        }
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
