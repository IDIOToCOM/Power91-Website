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

final class AdminLogoTest extends WebTestCase
{
    public function testStaffCanReplaceTheStationLogoAndFavicon(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/admin-panel');
        $client->submit($crawler->selectButton('Sign in')->form([
            'username' => 'studio@power91.local',
            'password' => 'ChangeMeAdmin91',
        ]));

        $crawler = $client->request('GET', '/admin-panel/logo');
        $form = $crawler->selectButton('Save logo')->form();
        $form['logo']->upload(new UploadedFile(
            dirname(__DIR__, 2).'/assets/images/power91-logo.webp',
            'logo.webp',
            'image/webp',
            null,
            true,
        ));
        $client->submit($form);
        self::assertResponseRedirects('/admin-panel/logo');

        $client->followRedirect();

        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('link[rel="icon"][href="/favicon.svg"]');
        $html = $crawler->html();
        self::assertStringContainsString('media/brand/logo-', $html);
        $client->request('GET', '/favicon.svg');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('fill="#ffffff"', $client->getResponse()->getContent());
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
