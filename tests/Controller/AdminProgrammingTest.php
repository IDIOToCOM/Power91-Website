<?php

namespace App\Tests\Controller;

use App\Entity\AirHost;
use App\Entity\BoardMarker;
use App\Entity\ProgramSlot;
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
        self::assertSelectorNotExists('#air_host_showName');
        self::assertSelectorTextContains('.admin-host-sheet', 'No show yet');
        $form = $crawler->selectButton('Save')->form([
            'air_host[name]' => 'Board Tester',
            'air_host[role]' => 'Fill-in',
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

        $crawler = $client->request('GET', '/team');
        $card = $crawler->filter('.host-card')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Tester'),
        );
        self::assertSelectorTextNotContains('.host-grid', 'Test Hour');
        self::assertStringNotContainsString('Board Test Show', $card->text());

        $this->removeShow($client, 'Night Frequency');
        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        self::assertSelectorExists('input[name="program_slot[hosts][]"]');
        self::assertSelectorExists('#program_slot_hosts[data-controller="multi-select"]');
        self::assertSelectorExists('#program_slot_weekdays[data-controller="multi-select"]');
        self::assertSelectorExists('#program_slot_startHour optgroup[label="AM"]');
        self::assertSelectorExists('#program_slot_startHour optgroup[label="PM"]');
        self::assertSelectorExists('#program_slot_endHour optgroup[label="AM"]');
        self::assertSelectorExists('#program_slot_endHour optgroup[label="PM"]');
        self::assertSelectorTextContains('#program_slot_startHour optgroup[label="AM"]', '12 AM');
        self::assertSelectorTextContains('#program_slot_startHour optgroup[label="PM"]', '12 PM');
        self::assertSelectorTextContains('#program_slot_endHour', '12 AM (end of day)');
        $this->tickHost($crawler, 'Board Tester');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Board Test Show',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '19',
            'program_slot[endHour]' => '20',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/schedule');

        $client->request('GET', '/schedule');
        self::assertSelectorTextContains('.schedule-grid', 'Board Test Show');
        self::assertSelectorExists('.schedule-swatch[style*="#d32027"]');

        $crawler = $client->request('GET', '/team');
        $card = $crawler->filter('.host-card')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Tester'),
        );
        self::assertStringContainsString('Board Test Show', $card->text());

        $crawler = $client->request('GET', '/admin-panel/team');
        $adminCard = $crawler->filter('.admin-panel')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Tester'),
        );
        $client->submit($adminCard->selectButton('Remove')->form());
        self::assertResponseRedirects('/admin-panel/team');
        $client->followRedirect();
        self::assertSelectorTextContains('.admin-dialog', 'still on the schedule');

        $crawler = $client->request('GET', '/admin-panel/schedule');
        $row = $crawler->filter('tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Test Show'),
        );
        $client->submit($row->selectButton('Remove')->form());
        self::assertResponseRedirects('/admin-panel/schedule');

        $client->request('GET', '/schedule');
        self::assertSelectorTextNotContains('.schedule-grid', 'Board Test Show');

        $crawler = $client->request('GET', '/team');
        $card = $crawler->filter('.host-card')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Tester'),
        );
        self::assertStringNotContainsString('Board Test Show', $card->text());

        $crawler = $client->request('GET', '/admin-panel/team');
        $card = $crawler->filter('.admin-panel')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Board Tester'),
        );
        $client->submit($card->selectButton('Remove')->form());
        self::assertResponseRedirects('/admin-panel/team');

        $client->request('GET', '/team');
        self::assertSelectorTextNotContains('.host-grid', 'Board Tester');
    }

    public function testAShowCanHaveTwoHosts(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        foreach (['Pair Host A', 'Pair Host B'] as $index => $name) {
            $crawler = $client->request('GET', '/admin-panel/team/new');
            $form = $crawler->selectButton('Save')->form([
                'air_host[name]' => $name,
                'air_host[role]' => 'Co-host',
                'air_host[initials]' => 'P'.$index,
                'air_host[cardNumber]' => (string) (20 + $index),
                'air_host[accent]' => '#1a237e',
                'air_host[bio]' => 'Pair host for this test only.',
            ]);
            $client->submit($form);
            self::assertResponseRedirects('/admin-panel/team');
        }

        $this->removeShow($client, 'Night Frequency');
        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        $this->tickHost($crawler, 'Pair Host A');
        $this->tickHost($crawler, 'Pair Host B');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Pair Test Show',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '20',
            'program_slot[endHour]' => '21',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/schedule');

        $client->request('GET', '/schedule');
        self::assertSelectorTextContains('.schedule-grid', 'Pair Test Show');
        self::assertSelectorTextContains('.schedule-grid', 'Pair Host A & Pair Host B');

        $crawler = $client->request('GET', '/team');
        foreach (['Pair Host A', 'Pair Host B'] as $name) {
            $card = $crawler->filter('.host-card')->reduce(
                static fn ($node): bool => str_contains($node->text(), $name),
            );
            self::assertStringContainsString('Pair Test Show', $card->text());
        }

        $crawler = $client->request('GET', '/admin-panel/schedule');
        $row = $crawler->filter('tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Pair Test Show'),
        );
        $client->submit($row->selectButton('Remove')->form());

        $crawler = $client->request('GET', '/admin-panel/team');
        foreach (['Pair Host A', 'Pair Host B'] as $name) {
            $card = $crawler->filter('.admin-panel')->reduce(
                static fn ($node): bool => str_contains($node->text(), $name),
            );
            $client->submit($card->selectButton('Remove')->form());
            $crawler = $client->request('GET', '/admin-panel/team');
        }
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

    public function testAShowCannotOverlapAnotherShowOnTheSameDay(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Morning Clash',
            'program_slot[hostName]' => 'Power 91 Automation',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '8',
            'program_slot[endHour]' => '12',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-field__errors', 'Morning Power already airs Monday at 6 AM – 10 AM');

        $client->request('GET', '/schedule');
        self::assertSelectorTextNotContains('.schedule-grid', 'Morning Clash');

        $crawler = $client->request('GET', '/admin-panel/schedule');
        $row = $crawler->filter('tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Morning Power'),
        );
        $client->click($row->selectLink('Edit')->link());
        $form = $client->getCrawler()->selectButton('Save')->form([
            'program_slot[title]' => 'Morning Power',
            'program_slot[genre]' => 'Hits & talk',
            'program_slot[startHour]' => '6',
            'program_slot[endHour]' => '10',
        ]);
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/schedule');

        $this->removeShow($client, 'Night Frequency');

        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Touch Base',
            'program_slot[hostName]' => 'Power 91 Automation',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '19',
            'program_slot[endHour]' => '21',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/schedule');

        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Touch Next',
            'program_slot[hostName]' => 'Power 91 Automation',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '21',
            'program_slot[endHour]' => '23',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/schedule');

        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Touch Clash',
            'program_slot[hostName]' => 'Power 91 Automation',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '20',
            'program_slot[endHour]' => '22',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-field__errors', 'already airs Monday');

        $crawler = $client->request('GET', '/admin-panel/schedule/new');
        $form = $crawler->selectButton('Save')->form([
            'program_slot[title]' => 'Overnight Clash',
            'program_slot[hostName]' => 'Power 91 Automation',
            'program_slot[genre]' => 'Test',
            'program_slot[startHour]' => '22',
            'program_slot[endHour]' => '2',
        ]);
        $days = $form['program_slot[weekdays]'];
        $days[array_key_first($days)]->tick();
        $client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-field__errors', 'already airs Monday');
    }

    private function tickHost(\Symfony\Component\DomCrawler\Crawler $crawler, string $name): void
    {
        $label = $crawler->filter('#program_slot_hosts label')->reduce(
            static fn ($node): bool => trim($node->text()) === $name,
        );
        self::assertCount(1, $label);
        $id = $label->attr('for');
        self::assertNotNull($id);
        $node = $crawler->filter('#'.$id)->getNode(0);
        self::assertInstanceOf(\DOMElement::class, $node);
        $node->setAttribute('checked', 'checked');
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
        $this->removeProgrammingFixtures();
        $this->resetSchedule();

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

    private function removeProgrammingFixtures(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $slotTitles = ['Board Test Show', 'Pair Test Show', 'Morning Clash', 'Touch Base', 'Touch Next', 'Touch Clash', 'Overnight Clash'];
        $hostNames = ['Board Tester', 'Pair Host A', 'Pair Host B', 'Call Sign Tester'];

        foreach ($em->getRepository(ProgramSlot::class)->findAll() as $slot) {
            if (!\in_array($slot->getTitle(), $slotTitles, true)) {
                continue;
            }
            foreach ($slot->getHosts()->toArray() as $host) {
                $slot->removeHost($host);
            }
            $em->remove($slot);
        }

        foreach ($em->getRepository(AirHost::class)->findAll() as $host) {
            if (\in_array($host->getName(), $hostNames, true)) {
                $em->remove($host);
            }
        }

        $em->flush();
    }

    private function resetSchedule(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        foreach ($em->getRepository(ProgramSlot::class)->findAll() as $slot) {
            foreach ($slot->getHosts()->toArray() as $host) {
                $slot->removeHost($host);
            }
            $em->remove($slot);
        }

        $marker = $em->find(BoardMarker::class, 'schedule');
        if ($marker instanceof BoardMarker) {
            $em->remove($marker);
        }

        $em->flush();
    }

    private function removeShow(\Symfony\Bundle\FrameworkBundle\KernelBrowser $client, string $title): void
    {
        $crawler = $client->request('GET', '/admin-panel/schedule');
        $row = $crawler->filter('tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), $title),
        );
        self::assertGreaterThan(0, $row->count());
        $client->submit($row->selectButton('Remove')->form());
        self::assertResponseRedirects('/admin-panel/schedule');
    }
}
