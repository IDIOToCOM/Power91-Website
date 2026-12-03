<?php

namespace App\Twig;

use App\Station\StationLogo;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class StationLogoExtension extends AbstractExtension
{
    public function __construct(
        private readonly StationLogo $logo,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('station_logo', $this->logo->path(...)),
        ];
    }
}
