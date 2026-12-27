<?php

namespace App\Controller;

use App\Repository\StationNewsRepository;
use App\Station\FacebookLiveLookup;
use App\Station\StationBoard;
use App\Station\StationCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NewsController extends AbstractController
{
    public function __construct(
        private readonly StationCatalog $catalog,
        private readonly StationBoard $board,
        private readonly StationNewsRepository $news,
        private readonly FacebookLiveLookup $facebookLive,
        #[Autowire('%env(RADIO_STREAM_URL)%')]
        private readonly string $streamUrl,
    ) {
    }

    #[Route('/news', name: 'news_search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        if (mb_strlen($query) > 80) {
            $query = mb_substr($query, 0, 80);
        }

        $now = $this->catalog->now();
        if ('' === $query) {
            $page = $this->news->findNewsPage($now);

            return $this->render('station/news_index.html.twig', $this->playerContext() + [
                'leads' => $page['leads'],
                'sidebar' => $page['sidebar'],
            ]);
        }

        return $this->render('station/news_search.html.twig', $this->playerContext() + [
            'query' => $query,
            'results' => $this->news->searchPublished($query, $now),
        ]);
    }

    #[Route('/news/{slug}', name: 'news_show', methods: ['GET'])]
    public function show(string $slug): Response
    {
        $now = $this->catalog->now();
        $item = $this->news->findPublishedBySlug($slug, $now);
        if (null === $item) {
            throw $this->createNotFoundException();
        }

        return $this->render('station/news_show.html.twig', $this->playerContext() + [
            'story' => $item,
            'otherNews' => $this->news->findOtherNews($item, $now),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function playerContext(): array
    {
        return [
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
        ];
    }
}