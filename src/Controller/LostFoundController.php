<?php

namespace App\Controller;

use App\Repository\LostFoundRepository;
use App\Station\FacebookLiveLookup;
use App\Station\LostFoundCatalog;
use App\Station\StationBoard;
use App\Station\StationCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LostFoundController extends AbstractController
{
    public function __construct(
        private readonly StationCatalog $catalog,
        private readonly StationBoard $board,
        private readonly LostFoundRepository $items,
        private readonly FacebookLiveLookup $facebookLive,
        #[Autowire('%env(RADIO_STREAM_URL)%')]
        private readonly string $streamUrl,
    ) {
    }

    #[Route('/lost-and-found', name: 'lost_found', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $kind = LostFoundCatalog::kind($request->query->getString('kind'));
        $category = LostFoundCatalog::category($request->query->getString('category'));
        $query = trim($request->query->getString('keyword'));
        if (mb_strlen($query) > 80) {
            $query = mb_substr($query, 0, 80);
        }

        return $this->render('station/lost_found.html.twig', [
            'onAir' => $this->board->onAir(),
            'streamUrl' => $this->streamUrl,
            'facebookLive' => null,
            'facebookPageUrl' => $this->facebookLive->pageUrl(),
            'stationName' => StationCatalog::NAME,
            'stationTagline' => StationCatalog::TAGLINE,
            'stationCity' => StationCatalog::CITY,
            'studioLine' => StationCatalog::STUDIO_LINE,
            'textLine' => StationCatalog::TEXT_LINE,
            'studioAddress' => StationCatalog::STUDIO_ADDRESS,
            'studioHours' => StationCatalog::STUDIO_HOURS,
            'stationTimezone' => StationCatalog::TIMEZONE,
            'timezoneLabel' => StationCatalog::TIMEZONE_LABEL,
            'kinds' => LostFoundCatalog::PUBLIC_STATUSES,
            'categories' => LostFoundCatalog::CATEGORIES,
            'selectedKind' => $kind ?? '',
            'selectedCategory' => $category ?? '',
            'query' => $query,
            'items' => $this->items->findPublic($kind, $category, $query),
        ]);
    }
}
