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

final class AdminAccountTest extends WebTestCase
{
    public function testAdminCanCreateSuspendAndDeleteAnEmployee(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/accounts/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#employee_account_username_help', 'Capital letters must match');
        self::assertSelectorTextContains('#employee_account_password_help', 'at least 12 characters');
        $client->submit($crawler->selectButton('Save account')->form([
            'employee_account[username]' => 'board.helper',
            'employee_account[password]' => 'HelperPass91',
            'employee_account[confirmPassword]' => 'HelperPass91',
        ]));
        self::assertResponseRedirects('/admin-panel/accounts');
        $client->followRedirect();
        self::assertSelectorTextContains('table', 'board.helper');

        $crawler = $client->request('GET', '/admin-panel/accounts');
        $client->submit($crawler->filter('tr')->reduce(static fn ($row): bool => str_contains($row->text(), 'board.helper'))->selectButton('Suspend')->form());
        self::assertResponseRedirects('/admin-panel/accounts');

        $crawler = $client->request('GET', '/admin-panel/accounts');
        $client->submit($crawler->selectButton('Log out')->form());

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'board.helper',
            'password' => 'HelperPass91',
        ]));
        self::assertResponseRedirects('/admin-panel');
        $client->followRedirect();
        self::assertSelectorTextContains('.login-error', 'This account is suspended');

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));
        $crawler = $client->request('GET', '/admin-panel/accounts');
        $client->submit($crawler->filter('tr')->reduce(static fn ($row): bool => str_contains($row->text(), 'board.helper'))->selectButton('Delete')->form());
        self::assertResponseRedirects('/admin-panel/accounts');
        $client->followRedirect();
        self::assertSelectorTextNotContains('table', 'board.helper');
    }

    public function testShortPasswordDoesNotCreateAnAccount(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/accounts/new');
        $client->submit($crawler->selectButton('Save account')->form([
            'employee_account[username]' => 'short.pass',
            'employee_account[password]' => 'shortpass',
            'employee_account[confirmPassword]' => 'shortpass',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', 'The account was not saved');
        self::assertSelectorTextContains('.admin-field__errors', 'Use at least 12 characters.');

        $client->request('GET', '/admin-panel/accounts');
        self::assertSelectorTextNotContains('table', 'short.pass');
    }

    public function testUsernameKeepsCapitalLettersAndMustMatchAtSignIn(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/accounts/new');
        $client->submit($crawler->selectButton('Save account')->form([
            'employee_account[username]' => 'News.Desk',
            'employee_account[password]' => 'NewsDeskPass91',
            'employee_account[confirmPassword]' => 'NewsDeskPass91',
        ]));
        self::assertResponseRedirects('/admin-panel/accounts');
        $client->followRedirect();
        self::assertSelectorTextContains('table', 'News.Desk');
        self::assertSelectorTextNotContains('table', 'news.desk');

        $client->submit($client->getCrawler()->selectButton('Log out')->form());

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'news.desk',
            'password' => 'NewsDeskPass91',
        ]));
        self::assertResponseRedirects('/admin-panel');
        $client->followRedirect();
        self::assertSelectorTextContains('.login-error', 'Username or password is not correct.');

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'News.Desk',
            'password' => 'NewsDeskPass91',
        ]));
        self::assertResponseRedirects('/admin-panel/dashboard');
        $client->followRedirect();
        $client->submit($client->getCrawler()->selectButton('Log out')->form());

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));
        $crawler = $client->request('GET', '/admin-panel/accounts/new');
        $client->submit($crawler->selectButton('Save account')->form([
            'employee_account[username]' => 'news.desk',
            'employee_account[password]' => 'NewsDeskPass91',
            'employee_account[confirmPassword]' => 'NewsDeskPass91',
        ]));
        self::assertResponseRedirects('/admin-panel/accounts');
        $client->followRedirect();
        self::assertSelectorTextContains('table', 'News.Desk');
        self::assertSelectorTextContains('table', 'news.desk');

        $crawler = $client->request('GET', '/admin-panel/accounts');
        $client->submit($crawler->filter('tr')->reduce(static fn ($row): bool => str_contains($row->text(), 'News.Desk'))->selectButton('Delete')->form());
        self::assertResponseRedirects('/admin-panel/accounts');
        $crawler = $client->request('GET', '/admin-panel/accounts');
        $client->submit($crawler->filter('tr')->reduce(static fn ($row): bool => str_contains($row->text(), 'news.desk'))->selectButton('Delete')->form());
        self::assertResponseRedirects('/admin-panel/accounts');
    }

    public function testEmployeeCannotSeeOrOpenManageUsers(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();
        $this->ensureEmployee();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'board.helper',
            'password' => 'HelperPass91',
        ]));
        self::assertResponseRedirects('/admin-panel/dashboard');

        $client->request('GET', '/admin-panel/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('nav', 'Manage Users');

        $client->request('GET', '/admin-panel/accounts');
        self::assertResponseStatusCodeSame(404);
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
        $users = self::getContainer()->get(UserRepository::class);
        foreach (['board.helper', 'News.Desk', 'news.desk'] as $username) {
            $helper = $users->findOneByUsername($username);
            if ($helper instanceof User) {
                $em->remove($helper);
            }
        }
        $em->flush();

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

    private function ensureEmployee(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $users = self::getContainer()->get(UserRepository::class);
        $helper = $users->findOneByUsername('board.helper') ?? new User();
        $helper->setUsername('board.helper');
        $helper->setRole(User::ROLE_EMPLOYEE);
        $helper->setSuspended(false);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $helper->setPassword($hasher->hashPassword($helper, 'HelperPass91'));
        $em->persist($helper);
        $em->flush();
    }
}
