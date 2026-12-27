<?php

namespace App\Tests\Controller;

use App\Entity\StationNews;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class StationNewsTest extends WebTestCase
{
    private static string $fixtureImage;

    public static function setUpBeforeClass(): void
    {
        self::$fixtureImage = dirname(__DIR__, 2).'/assets/images/power91-logo.png';
    }

    public function testAdminCanPublishStationNews(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/news/new');
        self::assertSelectorNotExists('[name="station_news[teaser]"]');
        $form = $crawler->selectButton('Save')->form([
            'station_news[title]' => 'Boulevard remote this Sunday',
            'station_news[slug]' => 'boulevard-remote-sunday',
            'station_news[body]' => "The studio rolls out with requests, shout-outs, and a sunset mix.",
            'station_news[tagsText]' => 'STUDIO, COMMUNITY',
            'station_news[publishedAt]' => (new \DateTimeImmutable('today 16:00', new \DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i'),
            'station_news[homepageHideDays]' => (string) StationNews::HOMEPAGE_HIDE_WEEK,
            'station_news[featured]' => '1',
            'station_news[published]' => '1',
        ]);

        $form['station_news[imageFile]']->upload(
            new UploadedFile(self::$fixtureImage, 'cover.png', 'image/png', null, true),
        );
        $client->submit($form);

        self::assertResponseRedirects('/admin-panel/news');
        $client->followRedirect();

        $crawler = $client->request('GET', '/admin-panel/news/new');
        $form = $crawler->selectButton('Save')->form([
            'station_news[title]' => 'Same address',
            'station_news[slug]' => 'boulevard-remote-sunday',
            'station_news[body]' => 'This slug is already taken.',
            'station_news[publishedAt]' => (new \DateTimeImmutable('today 17:00', new \DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i'),
            'station_news[homepageHideDays]' => (string) StationNews::HOMEPAGE_HIDE_NONE,
        ]);
        $form['station_news[imageFile]']->upload(
            new UploadedFile(self::$fixtureImage, 'cover.png', 'image/png', null, true),
        );
        $client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-news-editor', 'already used by another story');

        $crawler = $client->request('GET', '/admin-panel/news/new');
        self::assertSelectorNotExists('[data-controller="news-slug"]');
        $form = $crawler->selectButton('Save')->form([
            'station_news[title]' => 'Night show notes',
            'station_news[slug]' => '',
            'station_news[body]' => 'Charlie keeps the late records long and the talk quiet.',
            'station_news[publishedAt]' => (new \DateTimeImmutable('today 09:00', new \DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i'),
            'station_news[homepageHideDays]' => (string) StationNews::HOMEPAGE_HIDE_NONE,
            'station_news[published]' => '1',
        ]);
        $form['station_news[imageFile]']->upload(
            new UploadedFile(self::$fixtureImage, 'cover.png', 'image/png', null, true),
        );
        $client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-news-editor', 'Enter a URL slug');

        $crawler = $client->request('GET', '/admin-panel/news/new');
        $form = $crawler->selectButton('Save')->form([
            'station_news[title]' => 'Night show notes',
            'station_news[slug]' => 'night-show-notes',
            'station_news[body]' => 'Charlie keeps the late records long and the talk quiet.',
            'station_news[publishedAt]' => (new \DateTimeImmutable('today 09:00', new \DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i'),
            'station_news[homepageHideDays]' => (string) StationNews::HOMEPAGE_HIDE_NONE,
            'station_news[published]' => '1',
        ]);
        $form['station_news[imageFile]']->upload(
            new UploadedFile(self::$fixtureImage, 'cover.png', 'image/png', null, true),
        );
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/news');

        $crawler = $client->request('GET', '/admin-panel/news/new');
        $form = $crawler->selectButton('Save')->form([
            'station_news[title]' => 'Later unpinned bulletin',
            'station_news[slug]' => 'later-unpinned-bulletin',
            'station_news[body]' => 'This went up later and stays under the pinned story.',
            'station_news[publishedAt]' => (new \DateTimeImmutable('today 20:00', new \DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i'),
            'station_news[homepageHideDays]' => (string) StationNews::HOMEPAGE_HIDE_NONE,
            'station_news[published]' => '1',
        ]);
        $form['station_news[imageFile]']->upload(
            new UploadedFile(self::$fixtureImage, 'cover.png', 'image/png', null, true),
        );
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/news');

        $crawler = $client->request('GET', '/news');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.news-lead', 'Boulevard remote this Sunday');
        self::assertSelectorExists('.news-lead .news-pin-icon');
        self::assertSelectorTextContains('.news-lead', 'The studio rolls out with requests');
        self::assertSelectorTextContains('.news-other', 'Other news');
        self::assertSelectorTextContains('.news-other', 'Later unpinned bulletin');
        self::assertSelectorTextContains('.news-other', 'Night show notes');
        self::assertSame('Boulevard remote this Sunday', trim($crawler->filter('.news-lead h1')->text()));
        self::assertGreaterThan(0, $crawler->filter('.news-other time')->count());
        $unpinned = $crawler->filter('.news-other__card')->reduce(
            static fn ($node) => str_contains($node->text(), 'Later unpinned bulletin'),
        );
        self::assertCount(1, $unpinned);
        self::assertCount(0, $unpinned->filter('.news-pin-icon'));
        self::assertCount(0, $crawler->filter('.news-other .news-pin-icon'));

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $nightShow = $em->getRepository(StationNews::class)->findOneBy(['slug' => 'night-show-notes']);
        self::assertInstanceOf(StationNews::class, $nightShow);
        $crawler = $client->request('GET', '/admin-panel/news/'.$nightShow->getId().'/edit');
        $form = $crawler->selectButton('Save')->form([
            'station_news[title]' => 'Night show notes',
            'station_news[slug]' => 'night-show-notes',
            'station_news[body]' => 'Charlie keeps the late records long and the talk quiet.',
            'station_news[publishedAt]' => (new \DateTimeImmutable('today 09:00', new \DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i'),
            'station_news[homepageHideDays]' => (string) StationNews::HOMEPAGE_HIDE_NONE,
            'station_news[featured]' => '1',
            'station_news[published]' => '1',
        ]);
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/news');

        $em->clear();
        $boulevard = $em->getRepository(StationNews::class)->findOneBy(['slug' => 'boulevard-remote-sunday']);
        $nightShow = $em->getRepository(StationNews::class)->findOneBy(['slug' => 'night-show-notes']);
        self::assertInstanceOf(StationNews::class, $boulevard);
        self::assertInstanceOf(StationNews::class, $nightShow);
        self::assertNotNull($boulevard->getPinnedAt());
        self::assertNotNull($nightShow->getPinnedAt());
        $this->setPinnedAt($boulevard, new \DateTimeImmutable('2026-12-24 08:00:00'));
        $this->setPinnedAt($nightShow, new \DateTimeImmutable('2026-12-24 09:30:00'));
        $em->flush();

        $crawler = $client->request('GET', '/news');
        self::assertResponseIsSuccessful();
        $leadTitles = $crawler->filter('.news-lead h1')->each(
            static fn ($node) => trim($node->text()),
        );
        self::assertSame(['Night show notes', 'Boulevard remote this Sunday'], $leadTitles);
        self::assertCount(2, $crawler->filter('.news-lead .news-pin-icon'));
        self::assertSame('Later unpinned bulletin', trim($crawler->filter('.news-other__card h3')->first()->text()));
        self::assertCount(0, $crawler->filter('.news-other .news-pin-icon'));

        $client->request('GET', '/news/night-show-notes');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/news/boulevard-remote-sunday');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.news-article__body', 'sunset mix');
        self::assertSelectorTextContains('.news-article__when', 'Pinned');
        self::assertSelectorTextContains('.news-aside', 'Other news');

        $client->request('GET', '/news?q=Boulevard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#station-news', 'Boulevard remote this Sunday');

        $client->request('GET', '/news?q=zzzz-no-match');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#station-news', 'No stories match');
    }

    private function setPinnedAt(StationNews $story, \DateTimeImmutable $pinnedAt): void
    {
        $property = new \ReflectionProperty(StationNews::class, 'pinnedAt');
        $property->setValue($story, $pinnedAt);
    }

    private function prepareDatabase(): void
    {
        $application = new Application(self::getContainer()->get('kernel'));
        $application->setAutoExit(false);
        $application->run(new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
        ]), new NullOutput());
        self::getContainer()->get('cache.rate_limiter')->clear();

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM App\Entity\StationNews n')->execute();

        $users = self::getContainer()->get(UserRepository::class);
        if ($users->findOneByUsername('studio@power91.local') instanceof User) {
            return;
        }

        $user = new User();
        $user->setUsername('studio@power91.local');
        $user->setRole(User::ROLE_ADMIN);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, 'ChangeMeAdmin91'));

        $em->persist($user);
        $em->flush();
    }
}