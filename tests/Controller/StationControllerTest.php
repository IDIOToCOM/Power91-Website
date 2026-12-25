<?php

namespace App\Tests\Controller;

use App\Entity\BoardSetting;
use App\Repository\BoardSettingRepository;
use App\Station\FacebookWatchSettings;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class StationControllerTest extends WebTestCase
{
    public function testHomePagePresentsTheStation(): void
    {
        $client = static::createClient();
        $this->allowFacebookLiveOnHomepage();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.home-stage');
        self::assertSelectorExists('ribbon-wave.home-ribbons');
        self::assertSelectorExists('video.home-stage__video[autoplay][muted][loop][preload="metadata"]');
        self::assertSelectorExists('video.home-stage__video source[type="video/mp4"]');
        self::assertStringContainsString('full power 91 video', (string) $crawler->filter('video.home-stage__video source')->attr('src'));
        self::assertSelectorExists('button.home-stage__sound[aria-label="Unmute video"]');
        self::assertSelectorExists('button.home-stage__sound svg');
        self::assertSelectorExists('.nav-more__button');
        self::assertSelectorExists('.site-nav > a[href="/schedule"]');
        self::assertSelectorNotExists('.nav-more__menu a[href="/schedule"]');
        self::assertSelectorExists('a[href="/news"]');
        self::assertSelectorExists('form.news-search');
        self::assertSelectorExists('#live-player');
        self::assertSelectorExists('#live-player [data-controller="clock"]');
        self::assertSelectorExists('#live-player .player-slot:not(.visually-hidden)');
        $playerSlot = trim($crawler->filter('#live-player .player-slot')->text());
        self::assertMatchesRegularExpression('/^\d{1,2} (AM|PM) – \d{1,2} (AM|PM) · .+$/u', $playerSlot);
        self::assertSelectorExists('.site-header .site-nav');
        self::assertSelectorExists('#facebook-live');
        self::assertSelectorExists('#embedvidio-01a2a6ec-a12c-7e6e-9a7d-c917e3fa5bb0');
        self::assertSelectorExists('script[src="https://www.embedvid.io/embedjs/embedvidio.js"]');
        self::assertStringContainsString('embedvidio:live', $client->getResponse()->getContent());
        self::assertStringContainsString('allowfullscreen', $client->getResponse()->getContent());
        self::assertSelectorExists('a.facebook-live-phone-play');
        self::assertSelectorExists('#facebook-live[hidden]');
        self::assertGreaterThan(0, $crawler->filter('[data-controller="clock"]')->count());
        self::assertSelectorNotExists('img.home-mic');
        self::assertStringNotContainsString('home-mic.png', (string) $client->getResponse()->getContent());
        self::assertSelectorTextContains('.home-stage__kicker', 'On the air now');
        self::assertGreaterThan(0, $crawler->filter('a[href="/schedule"]')->count());
    }

    public function testRibbonExperimentRendersTheAnimatedCanvas(): void
    {
        $client = static::createClient();
        $client->request('GET', '/ribbon');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('ribbon-wave');
        self::assertSelectorExists('script[src*="ribbon_wave"]');
    }

    public function testOnAirTeamListsCurrentHosts(): void
    {
        $client = static::createClient();
        $client->request('GET', '/team');

        self::assertResponseIsSuccessful();
        foreach (['John Navarro', 'Dions Manaban', 'Ms. Jo', 'Anthony', 'Charlie'] as $name) {
            self::assertSelectorTextContains('.host-grid', $name);
        }
    }

    public function testCorePagesRender(): void
    {
        $client = static::createClient();

        foreach (['/schedule', '/team', '/about', '/contact', '/news'] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful($path);
        }

        $client->request('GET', '/about');
        self::assertSelectorTextContains('h1', 'Dumaguete’s station for music and public service');
        self::assertSelectorTextContains('body', '91.7');
        self::assertSelectorTextContains('body', 'Gold Label Broadcasting System');
        self::assertSelectorTextContains('body', 'Danilo B. Dy');
        self::assertSelectorTextContains('body', 'Operation Tabang');
        self::assertStringNotContainsString('Power Musikainan', (string) $client->getResponse()->getContent());
    }

    public function testNowPlayingReturnsJson(): void
    {
        $client = static::createClient();
        $this->allowFacebookLiveOnHomepage();
        $client->request('GET', '/now-playing');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('title', $payload);
        self::assertArrayHasKey('host', $payload);
        self::assertArrayHasKey('window', $payload);
        self::assertArrayHasKey('endsAt', $payload);
        self::assertArrayHasKey('facebookLive', $payload);
        self::assertNotSame('', $payload['title']);
        self::assertIsArray($payload['facebookLive']);
        self::assertArrayHasKey('embedUrl', $payload['facebookLive']);
        self::assertStringContainsString('facebook.com/plugins/video.php', $payload['facebookLive']['embedUrl']);
        self::assertStringContainsString(rawurlencode('/live/'), $payload['facebookLive']['embedUrl']);
    }

    private function migrateDatabase(): void
    {
        $application = new Application(self::getContainer()->get('kernel'));
        $application->setAutoExit(false);
        $application->run(new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
        ]), new NullOutput());
    }

    private function allowFacebookLiveOnHomepage(): void
    {
        try {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            if (!$em->getConnection()->createSchemaManager()->tablesExist(['board_setting'])) {
                return;
            }
            $settings = static::getContainer()->get(BoardSettingRepository::class);
            foreach ([FacebookWatchSettings::KEY_ENABLED, FacebookWatchSettings::KEY_URL, FacebookWatchSettings::KEY_LABEL] as $key) {
                $row = $settings->find($key);
                if ($row instanceof BoardSetting) {
                    $em->remove($row);
                }
            }
            $em->flush();
        } catch (\Throwable) {
            // Test sqlite may not be ready yet; native plugin still renders when nothing was removed.
        }
    }

    public function testPublicPagesSendSecurityHeaders(): void
    {
        $client = static::createClient();
        $client->request('GET', '/contact');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Frame-Options', 'SAMEORIGIN');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Referrer-Policy', 'strict-origin-when-cross-origin');
        $csp = (string) $client->getResponse()->headers->get('Content-Security-Policy');
        self::assertStringContainsString("frame-ancestors 'self'", $csp);
        self::assertStringContainsString('wss://ws.embedvid.io', $csp);
        self::assertStringContainsString('https://connect.facebook.net', $csp);
        self::assertFalse($client->getResponse()->headers->has('X-Powered-By'));
    }

    public function testContactFormRejectsEmptySubmission(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/contact');
        $form = $crawler->selectButton('Send advertising inquiry')->form([
            'contact[name]' => '',
            'contact[email]' => 'not-an-email',
            'contact[message]' => 'short',
        ]);
        $client->submit($form);

        self::assertResponseIsUnprocessable();
    }

    public function testContactFormSendsAValidRequest(): void
    {
        $client = static::createClient();
        $this->migrateDatabase();
        self::getContainer()->get('cache.rate_limiter')->clear();
        $crawler = $client->request('GET', '/contact');
        self::assertSelectorNotExists('select[name="contact[subject]"]');
        $form = $crawler->selectButton('Send advertising inquiry')->form([
            'contact[name]' => 'Local shop owner',
            'contact[email]' => 'ads@example.com',
            'contact[message]' => 'We want to place a weekday spot for our Dumaguete store opening.',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/contact');
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailHeaderSame($email, 'Subject', 'New Advertising Inquiry – Local shop owner');
        self::assertEmailAddressContains($email, 'reply-to', 'ads@example.com');
        self::assertEmailTextBodyContains($email, 'NEW ADVERTISING INQUIRY');
        self::assertEmailTextBodyContains($email, 'Full Name: Local shop owner');
        self::assertEmailTextBodyContains($email, 'Email Address: ads@example.com');
        self::assertEmailTextBodyContains($email, 'We want to place a weekday spot for our Dumaguete store opening.');
        self::assertEmailHtmlBodyContains($email, 'NEW ADVERTISING INQUIRY');
        self::assertEmailHtmlBodyContains($email, 'Local shop owner');
        self::assertEmailHtmlBodyContains($email, 'ads@example.com');
        self::assertEmailHtmlBodyContains($email, 'Website Advertising Inquiry System');
        $client->followRedirect();
        self::assertSelectorTextContains('.flash', 'Got it');
    }
}
