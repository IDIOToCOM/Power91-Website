<?php

namespace App\Twig;

use App\Station\FacebookWatchSettings;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class FacebookWatchExtension extends AbstractExtension
{
    public function __construct(
        private readonly FacebookWatchSettings $watchSettings,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('facebook_watch', $this->watchSettings->publicLink(...)),
        ];
    }
}