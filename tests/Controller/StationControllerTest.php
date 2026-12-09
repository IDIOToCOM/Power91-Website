<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StationControllerTest extends WebTestCase
{
    public function testHomePagePresentsTheStation(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#station-news');
        self::assertSelectorExists('form.news-search');
        self::assertSelectorExists('#live-player');
        self::assertSelectorExists('#live-player [data-controller="clock"]');
        self::assertSelectorExists('.site-header .site-nav');
        self::assertSelectorExists('#facebook-live');
        self::assertSame('facebook-live', $crawler->filter('#facebook-live')->attr('data-controller'));
        self::assertSelectorExists('#facebook-live iframe');
        self::assertGreaterThan(0, $crawler->filter('[data-controller="clock"]')->count());
        self::assertSelectorTextContains('.site-footer', 'Our Station Address');
        self::assertGreaterThan(0, $crawler->filter('a[href="/schedule"]')->count());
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

        foreach (['/schedule', '/team', '/about', '/contact'] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful($path);
        }
    }

    public function testNowPlayingReturnsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/now-playing');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('title', $payload);
        self::assertArrayHasKey('host', $payload);
        self::assertArrayHasKey('window', $payload);
        self::assertArrayHasKey('endsAt', $payload);
        self::assertArrayHasKey('facebookLive', $payload);
        self::assertNotSame('', $payload['title']);
        if (\is_array($payload['facebookLive'])) {
            self::assertArrayHasKey('embedUrl', $payload['facebookLive']);
            self::assertStringContainsString('facebook.com/plugins/video.php', $payload['facebookLive']['embedUrl']);
        }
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
