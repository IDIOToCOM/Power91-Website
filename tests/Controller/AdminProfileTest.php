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

final class AdminProfileTest extends WebTestCase
{
    public function testAdminCanUpdateUsernameAndPassword(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/profile');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Profile');
        self::assertInputValueSame('admin_profile[username]', 'studio@power91.local');

        $client->submit($crawler->selectButton('Save profile')->form([
            'admin_profile[username]' => 'studio.editor',
            'admin_profile[currentPassword]' => 'wrong',
            'admin_profile[newPassword]' => 'NewSecret91',
            'admin_profile[confirmPassword]' => 'NewSecret91',
        ]));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-form', 'Current password is not correct');

        $crawler = $client->request('GET', '/admin-panel/profile');
        $client->submit($crawler->selectButton('Save profile')->form([
            'admin_profile[username]' => 'studio.editor',
            'admin_profile[currentPassword]' => 'ChangeMeAdmin91',
            'admin_profile[newPassword]' => 'NewSecret91',
            'admin_profile[confirmPassword]' => 'NewSecret91',
        ]));
        self::assertResponseRedirects('/admin-panel/profile');
        $client->followRedirect();
        self::assertSelectorTextContains('.admin-flash', 'Profile saved');
        self::assertInputValueSame('admin_profile[username]', 'studio.editor');

        $crawler = $client->request('GET', '/admin-panel/profile');
        $client->submit($crawler->selectButton('Log out')->form());
        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio.editor',
            'password' => 'NewSecret91',
        ]));
        self::assertResponseRedirects('/admin-panel/dashboard');
    }

    private function prepareDatabase(): void
    {
        $application = new Application(self::getContainer()->get('kernel'));
        $application->setAutoExit(false);
        $application->run(new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
        ]), new NullOutput());

        $users = self::getContainer()->get(UserRepository::class);
        $existing = $users->findOneByUsername('studio.editor');
        $em = self::getContainer()->get(EntityManagerInterface::class);
        if ($existing instanceof User) {
            $em->remove($existing);
            $em->flush();
        }

        if ($users->findOneByUsername('studio@power91.local') instanceof User) {
            $user = $users->findOneByUsername('studio@power91.local');
            $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
            $user->setPassword($hasher->hashPassword($user, 'ChangeMeAdmin91'));
            $em->flush();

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
