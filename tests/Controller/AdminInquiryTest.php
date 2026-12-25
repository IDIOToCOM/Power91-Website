<?php

namespace App\Tests\Controller;

use App\Entity\ContactInquiry;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminInquiryTest extends WebTestCase
{
    public function testContactInquiryAppearsInAdminAndOnTheOverview(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/contact');
        $client->submit($crawler->selectButton('Send advertising inquiry')->form([
            'contact[name]' => 'Harbor Cafe',
            'contact[email]' => 'cafe@example.com',
            'contact[message]' => 'We want a morning spot for our new Dumaguete cafe opening.',
        ]));
        self::assertResponseRedirects('/contact');

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $saved = $em->getRepository(ContactInquiry::class)->findOneBy(['email' => 'cafe@example.com']);
        self::assertInstanceOf(ContactInquiry::class, $saved);
        self::assertSame('Harbor Cafe', $saved->getName());

        $client->request('GET', '/admin-panel/inquiries');
        self::assertResponseStatusCodeSame(404);

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $client->request('GET', '/admin-panel/inquiries');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Inquiries');
        self::assertSelectorTextContains('.admin-side nav', 'Inquiries');
        self::assertSelectorTextContains('.admin-table', 'Harbor Cafe');
        self::assertSelectorTextContains('.admin-table', 'cafe@example.com');
        self::assertSelectorTextContains('.admin-table', 'We want a morning spot for our new Dumaguete cafe opening.');

        $client->request('GET', '/admin-panel/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-board', 'Recent inquiries');
        self::assertSelectorTextContains('.admin-board', 'Harbor Cafe');
        self::assertSelectorTextNotContains('.admin-board', 'Airtime blocks');
        self::assertSelectorNotExists('.admin-bars');

        $crawler = $client->request('GET', '/admin-panel/inquiries');
        $client->submit($crawler->selectButton('Delete')->form());
        self::assertResponseRedirects('/admin-panel/inquiries');
        $client->followRedirect();
        self::assertSelectorTextContains('.admin-flash', 'Removed the inquiry from Harbor Cafe.');
        self::assertSelectorTextNotContains('.admin-table', 'Harbor Cafe');
        self::assertSelectorTextContains('.admin-table', 'No inquiries yet.');

        $em->clear();
        self::assertNull($em->getRepository(ContactInquiry::class)->findOneBy(['email' => 'cafe@example.com']));

        $client->request('GET', '/admin-panel/dashboard');
        self::assertSelectorTextNotContains('.admin-board', 'Harbor Cafe');
        self::assertSelectorTextContains('.admin-board', 'No inquiries yet');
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
        $em->createQuery('DELETE FROM App\Entity\ContactInquiry inquiry')->execute();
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

        $em->persist($user);
        $em->flush();
    }
}
