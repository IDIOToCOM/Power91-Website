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

final class LostFoundTest extends WebTestCase
{
    public function testStaffPublishesListingsAndPublicFiltersWork(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/lost-and-found/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="lost_found_item[status]"]');
        self::assertSelectorExists('input[name="lost_found_item[name]"]');
        self::assertSelectorNotExists('select[name="lost_found_item[kind]"]');
        self::assertSelectorCount(1, 'select[name="lost_found_item[status]"]');
        $client->submit($crawler->selectButton('Save')->form([
            'lost_found_item[status]' => 'active',
            'lost_found_item[category]' => 'phone',
            'lost_found_item[title]' => 'Red iPhone near the boulevard',
            'lost_found_item[name]' => '',
            'lost_found_item[description]' => 'Listener reported a red phone last seen by the seawall.',
            'lost_found_item[area]' => 'Rizal Boulevard',
            'lost_found_item[reportedAt]' => (new \DateTimeImmutable('-1 hour'))->format('Y-m-d\TH:i'),
        ]));
        self::assertResponseRedirects('/admin-panel/lost-and-found');

        $crawler = $client->request('GET', '/admin-panel/lost-and-found/new');
        $client->submit($crawler->selectButton('Save')->form([
            'lost_found_item[status]' => 'pickup',
            'lost_found_item[category]' => 'keys',
            'lost_found_item[title]' => 'Yawi nga naa sa estasyon',
            'lost_found_item[name]' => 'Ana Reyes',
            'lost_found_item[description]' => 'Nakit-an sa lobby.',
            'lost_found_item[area]' => 'Lobby sa estasyon',
            'lost_found_item[reportedAt]' => (new \DateTimeImmutable('-30 minutes'))->format('Y-m-d\TH:i'),
        ]));
        self::assertResponseRedirects('/admin-panel/lost-and-found');

        $client->request('GET', '/lost-and-found');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Lost & Found');
        self::assertSelectorTextContains('.lf-local-line', 'Nawala ug Nakit-an');
        self::assertSelectorTextContains('#lost-found', 'Red iPhone near the boulevard');
        self::assertSelectorTextContains('#lost-found', 'Yawi nga naa sa estasyon');
        self::assertSelectorTextContains('#lost-found .lf-card .lf-owner', 'Owner:');
        self::assertSelectorTextContains('#lost-found .lf-card .lf-owner', 'Ana Reyes');
        self::assertSelectorCount(1, '#lost-found .lf-card .lf-owner');
        self::assertSelectorNotExists('#lost-found .lf-chip--name');
        self::assertSelectorTextNotContains('#lost-found .lf-list', 'LF-');
        self::assertSelectorNotExists('#lost-found .lf-chip--ref');
        self::assertSelectorTextNotContains('#lost-found', 'Quote the listing number');
        self::assertSelectorTextContains('#lost-found .lf-card__status--found', 'AT THE STATION');
        self::assertSelectorTextContains('#lost-found .lf-card__status--found', 'NAA SA ESTASYON');
        self::assertSelectorTextContains('#lost-found .lf-card__status--lost', 'Still missing');
        self::assertSelectorNotExists('#lost-found .lf-card .lf-chip--lost');
        self::assertSelectorNotExists('#lost-found .lf-card .lf-chip--found');
        self::assertSelectorTextNotContains('#lost-found .lf-list', 'LOST / Nawala pa');
        self::assertSelectorTextContains('#lost-found .lf-filters', 'Still missing / Nawala pa');
        self::assertSelectorTextNotContains('#lost-found .lf-filters', 'LOST / Nawala pa');
        $client->request('GET', '/lost-and-found?kind=lost');
        self::assertSelectorTextContains('#lost-found', 'Red iPhone near the boulevard');
        self::assertSelectorTextNotContains('#lost-found .lf-list', 'Yawi nga naa sa estasyon');

        $client->request('GET', '/lost-and-found?kind=found&category=keys');
        self::assertSelectorTextContains('#lost-found', 'Yawi nga naa sa estasyon');
        self::assertSelectorTextNotContains('#lost-found .lf-list', 'Red iPhone');

        $client->request('GET', '/lost-and-found?keyword=boulevard');
        self::assertSelectorTextContains('#lost-found', 'Red iPhone near the boulevard');
        self::assertSelectorTextNotContains('#lost-found .lf-list', 'Yawi');

        $client->request('GET', '/lost-and-found?keyword=lobby');
        self::assertSelectorTextContains('#lost-found', 'Yawi nga naa sa estasyon');

        $client->request('GET', '/lost-and-found?keyword=Ana');
        self::assertSelectorTextContains('#lost-found', 'Yawi nga naa sa estasyon');
        self::assertSelectorTextNotContains('#lost-found .lf-list', 'Red iPhone');

        $crawler = $client->request('GET', '/admin-panel/lost-and-found/new');
        $client->submit($crawler->selectButton('Save')->form([
            'lost_found_item[status]' => 'active',
            'lost_found_item[category]' => 'other',
            'lost_found_item[title]' => '',
            'lost_found_item[reportedAt]' => (new \DateTimeImmutable())->format('Y-m-d\TH:i'),
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Enter a title. English or Bisaya is fine.');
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
        $em->createQuery('DELETE FROM App\Entity\LostFoundItem i')->execute();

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