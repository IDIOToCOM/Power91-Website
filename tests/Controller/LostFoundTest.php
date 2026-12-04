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
        $client->submit($crawler->selectButton('Save')->form([
            'lost_found_item[kind]' => 'lost',
            'lost_found_item[category]' => 'phone',
            'lost_found_item[titleEn]' => 'Red iPhone near the boulevard',
            'lost_found_item[titleLocal]' => '',
            'lost_found_item[descriptionEn]' => 'Listener reported a red phone last seen by the seawall.',
            'lost_found_item[descriptionLocal]' => '',
            'lost_found_item[areaEn]' => 'Rizal Boulevard',
            'lost_found_item[areaLocal]' => '',
            'lost_found_item[reportedAt]' => (new \DateTimeImmutable('-1 hour'))->format('Y-m-d\TH:i'),
            'lost_found_item[status]' => 'active',
            'lost_found_item[published]' => '1',
            'lost_found_item[internalNotes]' => 'Caller: desk log only',
        ]));
        self::assertResponseRedirects('/admin-panel/lost-and-found');

        $crawler = $client->request('GET', '/admin-panel/lost-and-found/new');
        $client->submit($crawler->selectButton('Save')->form([
            'lost_found_item[kind]' => 'found',
            'lost_found_item[category]' => 'keys',
            'lost_found_item[titleEn]' => '',
            'lost_found_item[titleLocal]' => 'Yawi nga naa sa estasyon',
            'lost_found_item[descriptionEn]' => '',
            'lost_found_item[descriptionLocal]' => 'Nakit-an sa lobby.',
            'lost_found_item[areaEn]' => '',
            'lost_found_item[areaLocal]' => 'Lobby sa estasyon',
            'lost_found_item[reportedAt]' => (new \DateTimeImmutable('-30 minutes'))->format('Y-m-d\TH:i'),
            'lost_found_item[status]' => 'active',
            'lost_found_item[published]' => '1',
        ]));
        self::assertResponseRedirects('/admin-panel/lost-and-found');

        $client->request('GET', '/lost-and-found');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Lost & Found');
        self::assertSelectorTextContains('.lf-local-line', 'Nawala ug Nakit-an');
        self::assertSelectorTextContains('#lost-found', 'Red iPhone near the boulevard');
        self::assertSelectorTextContains('#lost-found', 'Yawi nga naa sa estasyon');
        self::assertSelectorTextNotContains('#lost-found', 'desk log only');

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

        $crawler = $client->request('GET', '/admin-panel/lost-and-found/new');
        $client->submit($crawler->selectButton('Save')->form([
            'lost_found_item[kind]' => 'lost',
            'lost_found_item[category]' => 'other',
            'lost_found_item[titleEn]' => '',
            'lost_found_item[titleLocal]' => '',
            'lost_found_item[reportedAt]' => (new \DateTimeImmutable())->format('Y-m-d\TH:i'),
            'lost_found_item[status]' => 'active',
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Enter a title in English, Bisaya, or both.');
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
