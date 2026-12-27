<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class AssetByteRangeListener
{
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: 4096)]
    public function prepareAssetResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();
        if (!$response instanceof BinaryFileResponse || !$response->headers->has('X-Assets-Dev')) {
            return;
        }

        // Chrome keeps video responses open while the clip plays. The PHP
        // built-in server stops a request after 30 seconds, which cuts the
        // promo off before it finishes.
        set_time_limit(0);

        // Asset Mapper stops the response event before Symfony prepares file responses,
        // so video requests never receive Accept-Ranges or a 206 partial response.
        $response->prepare($event->getRequest());
    }
}
