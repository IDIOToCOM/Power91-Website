<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminProgrammingTest extends WebTestCase
{
    public function testWrongPasswordKeepsTheFormAndShowsAnError(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'wrong-password',
        ]));

        self::assertResponseRedirects('/admin-panel');
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.login-error', 'Username or password is not correct');
        self::assertSame('studio@power91.local', $client->getCrawler()->filter('input[name="username"]')->attr('value'));
    }

    public function testRepeatedWrongPasswordsAreThrottled(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();
        self::getContainer()->get('cache.rate_limiter')->clear();

        for ($i = 0; $i < 5; ++$i) {
            $crawler = $client->request('GET', '/admin-panel');
            $client->submit($crawler->selectButton('Sign in')->form([
                'username' => 'studio@power91.local',
                'password' => 'wrong-password',
            ]));
            self::assertResponseRedirects('/admin-panel');
        }

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));
        self::assertResponseRedirects('/admin-panel');
        $client->followRedirect();
        self::assertSelectorTextContains('.login-error', 'Too many sign-in attempts');
    }

    public function testAdminCanChangeTheTeamAndSchedule(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));
        self::assertResponseRedirects('/admin-panel/dashboard');

        $crawler = $client->request('GET', '/admin-panel/team/new');
        self::assertSelectorExists('[data-controller="host-photo"]');
        self::assertSelectorExists('[data-host-photo-target="preview"][hidden]');
        self::assertSelectorExists('label[for="air_host_imageFile"]');
        $form = $crawler->selectButton('Save')->form([
            'air_host[name]' => 'Board Tester',
            'air_host[role]' => 'Fill-in',
            'air_host[showName]' => 'Test Hour',
            'air_host[initials]' => 'BT',
            'air_host[cardNumber]' => '7',
            'air_host[accent]' => '#d32027',
            'air_host[bio]' => 'On the board for this test only.',
        ]);
        $form['air_host[imageFile]']->upload(
            new UploadedFile(dirname(__DIR__, 2).'/assets/images/power91-logo.png', 'host.png', 'image/png', null, true),
        );
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/team');

        $crawler = $client->request('GET', '/team');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.host-grid', 'Board Tester');
        self::assertSelectorExists('.host-card img[src*="media/hosts/"]');
        $card = $crawler->filter('.host-card')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Tester'),
        );
        $numbered = $crawler->filter('.host-card__number')->reduce(
            static fn ($node): bool => '7' === trim($node->text()) && str_contains((string) $node->attr('style'), '#d32027'),
        );
        self::assertGreaterThan(0, $numbered->count());
        $client->click($card->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.host-detail__bio', 'On the board for this test only.');

        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        self::assertSelectorExists('select[name="program_slot[hostName]"] option[value="Board Tester"]');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Board Test Show',
            'program_slot[hostName]' => 'Board Tester',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '1',
            'program_slot[endHour]' => '2',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/schedule');

        $client->request('GET', '/schedule');
        self::assertSelectorTextContains('.schedule-grid', 'Board Test Show');
        self::assertSelectorExists('.schedule-swatch[style*="#d32027"]');

        $crawler = $client->request('GET', '/admin-panel/schedule');
        $row = $crawler->filter('tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Test Show'),
        );
        $client->submit($row->selectButton('Remove')->form());
        self::assertResponseRedirects('/admin-panel/schedule');

        $client->request('GET', '/schedule');
        self::assertSelectorTextNotContains('.schedule-grid', 'Board Test Show');

        $crawler = $client->request('GET', '/admin-panel/team');
        $card = $crawler->filter('.admin-panel')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Tester'),
        );
        $client->submit($card->selectButton('Remove')->form());
        self::assertResponseRedirects('/admin-panel/team');

        $client->request('GET', '/team');
        self::assertSelectorTextNotContains('.host-grid', 'Board Tester');
    }

    public function testCallSignFitsInsideTheHostAvatar(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/team/new');
        $form = $crawler->selectButton('Save')->form([
            'air_host[name]' => 'Call Sign Tester',
            'air_host[role]' => 'Afternoon co-host',
            'air_host[showName]' => 'The Drive Home',
            'air_host[initials]' => 'POWER 8',
            'air_host[cardNumber]' => '8',
            'air_host[accent]' => '#7ec8f0',
            'air_host[bio]' => 'Call sign avatar check.',
        ]);
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/team');

        $crawler = $client->request('GET', '/team');
        self::assertResponseIsSuccessful();
        $card = $crawler->filter('.host-card')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Call Sign Tester'),
        );
        self::assertCount(1, $card);
        self::assertSelectorExists('.avatar--callsign .avatar__line');
        self::assertSame(['POWER', '8'], $card->filter('.avatar__line')->each(
            static fn ($node): string => trim($node->text()),
        ));

        $client->click($card->link());
        self::assertResponseIsSuccessful();
        self::assertSame(['POWER', '8'], $client->getCrawler()->filter('.host-card--detail .avatar__line')->each(
            static fn ($node): string => trim($node->text()),
        ));

        $crawler = $client->request('GET', '/admin-panel/team');
        $adminCard = $crawler->filter('.admin-panel')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Call Sign Tester'),
        );
        $client->submit($adminCard->selectButton('Remove')->form());
        self::assertResponseRedirects('/admin-panel/team');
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
