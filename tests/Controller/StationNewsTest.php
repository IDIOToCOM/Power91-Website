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
        self::$fixtureImage = dirname(__DIR__, 2).'/assets/images/power91-logo.webp';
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
        $form = $crawler->selectButton('Save')->form([
            'station_news[title]' => 'Boulevard remote this Sunday',
            'station_news[slug]' => 'boulevard-remote-sunday',
            'station_news[teaser]' => 'Power 91 takes the board to Rizal Boulevard.',
            'station_news[body]' => "The studio rolls out with requests, shout-outs, and a sunset mix.",
            'station_news[tagsText]' => 'STUDIO, COMMUNITY',
            'station_news[publishedAt]' => (new \DateTimeImmutable('-2 hours'))->format('Y-m-d\TH:i'),
            'station_news[homepageHideDays]' => (string) StationNews::HOMEPAGE_HIDE_WEEK,
            'station_news[featured]' => '1',
            'station_news[published]' => '1',
        ]);

        $form['station_news[imageFile]']->upload(
            new UploadedFile(self::$fixtureImage, 'cover.webp', 'image/webp', null, true),
        );
        $client->submit($form);

        self::assertResponseRedirects('/admin-panel/news');
        $client->followRedirect();

        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#station-news', 'Boulevard remote this Sunday');
        self::assertSelectorTextContains('#station-news .news-aside h2', 'Other news');

        $client->request('GET', '/news/boulevard-remote-sunday');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.news-article__body', 'sunset mix');
        self::assertSelectorTextContains('.news-aside', 'Other news');

        $client->request('GET', '/news?q=Boulevard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#station-news', 'Boulevard remote this Sunday');

        $client->request('GET', '/news?q=zzzz-no-match');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#station-news', 'No stories match');
    }

    private function prepareDatabase(): void
    {
        $application = new Application(self::getContainer()->get('kernel'));
        $application->setAutoExit(false);
        $application->run(new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
        ]), new NullOutput());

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