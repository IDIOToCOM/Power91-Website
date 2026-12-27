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
    public function testProfileShowsTheSignedInAccount(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $client->request('GET', '/admin-panel/profile');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Profile');
        self::assertSelectorTextContains('.admin-form-panel--summary strong', 'studio@power91.local');
        self::assertSelectorNotExists('form.admin-form');
        self::assertSelectorNotExists('input[name="admin_profile[username]"]');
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
