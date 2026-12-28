<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminLiveTest extends WebTestCase
{
    public function testStaffCanConfigureFacebookWatchLink(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/live');
        self::assertStringNotContainsString('How the player updates', $client->getResponse()->getContent());
        self::assertSelectorTextContains('.admin-top p', 'replaces the automatic live player');
        $client->submit($crawler->selectButton('Save')->form([
            'facebook_watch_settings[url]' => 'https://www.facebook.com/100063770387140/videos/1665201065092770/',
        ]));
        self::assertResponseRedirects('/admin-panel/live');

        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('#facebook-live');
        self::assertSelectorNotExists('#embedvidio-01a2a6ec-a12c-7e6e-9a7d-c917e3fa5bb0');
        self::assertSelectorExists('#facebook-manual');
        self::assertSelectorExists('#facebook-manual video[src*="facebook-manual-video"], #facebook-manual video[data-dash-video-id], #facebook-manual .facebook-manual-unavailable');
        self::assertSelectorNotExists('#facebook-manual iframe');
        self::assertSelectorNotExists('a.facebook-watch-link');

        $crawler = $client->request('GET', '/admin-panel/live');
        $client->submit($crawler->selectButton('Remove from homepage')->form());
        self::assertResponseRedirects('/admin-panel/live');

        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('#facebook-manual');
        self::assertSelectorNotExists('#facebook-live iframe');
        self::assertSelectorExists('#embedvidio-01a2a6ec-a12c-7e6e-9a7d-c917e3fa5bb0');
        self::assertSelectorExists('script[src="https://www.embedvid.io/embedjs/embedvidio.js"]');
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

        $users = self::getContainer()->get(UserRepository::class);
        if ($users->findOneByUsername('studio@power91.local') instanceof User) {
            return;
        }

        $user = new User();
        $user->setUsername('studio@power91.local');
        $user->setRole(User::ROLE_ADMIN);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, 'ChangeMeAdmin91'));

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();
    }
}