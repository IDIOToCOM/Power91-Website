<?php

namespace App\Controller;

use App\Repository\StationNewsRepository;
use App\Station\FacebookLiveLookup;
use App\Station\FacebookManualVideo;
use App\Station\StationBoard;
use App\Station\StationCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StationController extends AbstractController
{
    public function __construct(
        private readonly StationCatalog $catalog,
        private readonly StationBoard $board,
        private readonly StationNewsRepository $news,
        private readonly FacebookLiveLookup $facebookLive,
        private readonly FacebookManualVideo $manualVideo,
        #[Autowire('%env(RADIO_STREAM_URL)%')]
        private readonly string $streamUrl,
        #[Autowire('%env(FACEBOOK_LIVE_HOME)%')]
        private readonly string $facebookLiveHome,
        #[Autowire('%env(default::SOCIABLEKIT_EMBED_ID)%')]
        private readonly string $sociablekitEmbedId = '',
        #[Autowire('%env(default::EMBEDVID_WIDGET_ID)%')]
        private readonly string $embedvidWidgetId = '',
    ) {
    }

    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(): Response
    {
        $now = $this->catalog->now();
        $stories = $this->news->findForHomepage($now);

        return $this->render('station/home.html.twig', $this->playerContext() + [
            'shows' => $this->catalog->featuredShows(),
            'todaySlots' => $this->board->slotsForWeekday((int) $now->format('N')),
            'coastSpots' => $this->catalog->coastSpots(),
            'listenWays' => $this->catalog->listenWays(),
            'stationNews' => $stories,
            'useSociablekitLive' => 'sociablekit' === strtolower(trim($this->facebookLiveHome)),
            'sociablekitEmbedId' => trim($this->sociablekitEmbedId),
            'embedvidWidgetId' => trim($this->embedvidWidgetId),
        ]);
    }

    #[Route('/schedule', name: 'schedule', methods: ['GET'])]
    public function schedule(): Response
    {
        $now = $this->catalog->now();

        return $this->render('station/schedule.html.twig', $this->playerContext() + [
            'grid' => $this->board->weeklyGrid(),
            'today' => (int) $now->format('N'),
        ]);
    }

    #[Route('/team', name: 'team', methods: ['GET'])]
    public function team(): Response
    {
        return $this->render('station/team.html.twig', $this->playerContext() + [
            'hosts' => $this->board->hosts(),
        ]);
    }

    #[Route('/team/{id}', name: 'team_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function host(int $id): Response
    {
        $host = $this->board->host($id);
        if (!$host instanceof \App\Station\Host) {
            throw $this->createNotFoundException('Host not found.');
        }

        return $this->render('station/host_show.html.twig', $this->playerContext() + [
            'host' => $host,
        ]);
    }

    #[Route('/about', name: 'about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('station/about.html.twig', $this->playerContext());
    }

    #[Route('/now-playing', name: 'now_playing', methods: ['GET'])]
    public function nowPlaying(): JsonResponse
    {
        $slot = $this->board->onAir();
        $now = $this->catalog->now();
        $facebookLive = $this->facebookLive->pluginNowPlayingPayload();

        return $this->json([
            'title' => $slot->title,
            'host' => $slot->host,
            'genre' => $slot->genre,
            'window' => $slot->windowLabel(),
            'endsAt' => $slot->endsAt($now)->format(\DateTimeInterface::ATOM),
            'clock' => $now->format('g:i:s A T'),
            'facebookLive' => $facebookLive,
            'facebookPageUrl' => $this->facebookLive->pageUrl(),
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
            'facebookLivePluginEmbedUrl' => $this->facebookLive->homepagePluginEmbedUrl(),
            'facebookLiveManualEmbedUrl' => $this->facebookLive->manualPluginEmbedUrl(),
            'facebookLiveManualPermalink' => $this->facebookLive->manualPermalink(),
            'facebookManualUsesFile' => null !== $this->manualVideo->sourceUrl(),
            'facebookLiveHomepageHidden' => $this->facebookLive->homepageEmbedSuppressed(),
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
