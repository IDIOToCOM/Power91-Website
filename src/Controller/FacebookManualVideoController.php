<?php

namespace App\Controller;

use App\Station\FacebookManualVideo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class FacebookManualVideoController extends AbstractController
{
    public function __construct(
        private readonly FacebookManualVideo $manualVideo,
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    #[Route('/facebook-manual-video', name: 'facebook_manual_video', methods: ['GET'])]
    public function __invoke(Request $request): StreamedResponse
    {
        $source = $this->manualVideo->sourceUrl();
        if (null === $source) {
            throw $this->createNotFoundException('No manual video is available.');
        }

        set_time_limit(0);

        $headers = ['User-Agent' => 'Mozilla/5.0'];
        $range = $request->headers->get('Range');
        if (\is_string($range) && '' !== $range) {
            $headers['Range'] = $range;
        }

        $remote = $this->httpClient->request('GET', $source, [
            'buffer' => false,
            'headers' => $headers,
            'timeout' => 15,
            'max_duration' => 0,
        ]);

        $status = $remote->getStatusCode();
        $response = new StreamedResponse(function () use ($remote): void {
            foreach ($this->httpClient->stream($remote) as $chunk) {
                echo $chunk->getContent();
                flush();
            }
        }, $status);

        $remoteHeaders = $remote->getHeaders(false);
        foreach (['content-type', 'content-length', 'content-range', 'accept-ranges'] as $name) {
            $value = $remoteHeaders[$name][0] ?? null;
            if (\is_string($value) && '' !== $value) {
                $response->headers->set($name, $value);
            }
        }
        if (!$response->headers->has('Accept-Ranges')) {
            $response->headers->set('Accept-Ranges', 'bytes');
        }

        return $response;
    }
}
