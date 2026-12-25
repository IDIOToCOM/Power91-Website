<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class SecurityHeadersListener
{
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -2048)]
    public function addSecurityHeaders(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();
        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        $headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        if ($event->getRequest()->isSecure()) {
            foreach ($headers->getCookies() as $cookie) {
                if (!$cookie->isSecure()) {
                    $headers->setCookie($cookie->withSecure());
                }
            }
        }
    }

    private function contentSecurityPolicy(): string
    {
        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "script-src 'self' 'unsafe-inline' https://www.embedvid.io https://connect.facebook.net https://widgets.sociablekit.com https://cdn.dashjs.org https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://www.embedvid.io",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: https://cast5.asurahosting.com https://*.fbcdn.net https://*.facebook.com",
            "frame-src https://www.facebook.com https://web.facebook.com https://www.embedvid.io",
            "connect-src 'self' https://www.embedvid.io https://ws.embedvid.io wss://ws.embedvid.io https://*.facebook.com https://*.fbcdn.net https://cast5.asurahosting.com",
            "worker-src 'self' blob:",
        ]);
    }
}
