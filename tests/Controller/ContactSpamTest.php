<?php

namespace App\Tests\Controller;

use App\Entity\ContactInquiry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;

final class ContactSpamTest extends WebTestCase
{
    public function testContactPageHidesTheBotTrap(): void
    {
        $client = static::createClient();
        $client->request('GET', '/contact');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.contact-trap input[name="contact[website]"]');
        self::assertSelectorExists('input[name="contact[name]"]');
        self::assertSelectorExists('button[type="submit"]');
    }

    public function testHoneypotSubmissionIsNotSaved(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $crawler = $client->request('GET', '/contact');
        $client->submit($crawler->selectButton('Send advertising inquiry')->form([
            'contact[name]' => 'Spam Bot',
            'contact[email]' => 'bot@example.com',
            'contact[message]' => 'Buy cheap followers for your radio station today.',
            'contact[website]' => 'https://spam.example',
        ]));

        self::assertResponseRedirects('/contact');
        self::assertEmailCount(0);
        $client->followRedirect();
        self::assertSelectorTextContains('.flash', 'Got it');

        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertNull($em->getRepository(ContactInquiry::class)->findOneBy(['email' => 'bot@example.com']));
    }

    public function testRepeatedInquiriesFromTheSameVisitorAreBlocked(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        for ($i = 1; $i <= 3; ++$i) {
            $crawler = $client->request('GET', '/contact');
            $client->submit($crawler->selectButton('Send advertising inquiry')->form([
                'contact[name]' => 'Harbor Cafe',
                'contact[email]' => 'repeat@example.com',
                'contact[message]' => sprintf('We want a weekday spot for our Dumaguete cafe opening, request %d.', $i),
            ]));
            self::assertResponseRedirects('/contact');
            self::assertEmailCount(1);
        }

        $crawler = $client->request('GET', '/contact');
        $client->submit($crawler->selectButton('Send advertising inquiry')->form([
            'contact[name]' => 'Harbor Cafe',
            'contact[email]' => 'repeat@example.com',
            'contact[message]' => 'We want a weekday spot for our Dumaguete cafe opening, request 4.',
        ]));

        self::assertResponseRedirects('/contact');
        self::assertEmailCount(0);
        $client->followRedirect();
        self::assertSelectorTextContains('.flash--error', 'Please wait a while before sending another inquiry.');

        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertCount(3, $em->getRepository(ContactInquiry::class)->findBy(['email' => 'repeat@example.com']));
    }

    public function testABrokenMailerStillKeepsTheInquiry(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        self::getContainer()->set(MailerInterface::class, new class implements MailerInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                throw new \RuntimeException('The mailer DSN is invalid.');
            }
        });

        $crawler = $client->request('GET', '/contact');
        $client->submit($crawler->selectButton('Send advertising inquiry')->form([
            'contact[name]' => 'Harbor Cafe',
            'contact[email]' => 'mailer-fail@example.com',
            'contact[message]' => 'We want a weekday spot for our Dumaguete cafe opening.',
        ]));

        self::assertResponseRedirects('/contact');
        $client->followRedirect();
        self::assertSelectorTextContains('.flash', 'Got it');

        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertNotNull($em->getRepository(ContactInquiry::class)->findOneBy(['email' => 'mailer-fail@example.com']));
    }

    public function testTheSameInquiryIsNotSavedTwice(): void
    {
        $client = static::createClient();
        $this->prepareDatabase();

        $payload = [
            'contact[name]' => 'Harbor Cafe',
            'contact[email]' => 'same@example.com',
            'contact[message]' => 'We want a morning spot for our new Dumaguete cafe opening.',
        ];

        $crawler = $client->request('GET', '/contact');
        $client->submit($crawler->selectButton('Send advertising inquiry')->form($payload));
        self::assertResponseRedirects('/contact');
        self::assertEmailCount(1);

        $crawler = $client->request('GET', '/contact');
        $client->submit($crawler->selectButton('Send advertising inquiry')->form($payload));
        self::assertResponseRedirects('/contact');
        self::assertEmailCount(0);
        $client->followRedirect();
        self::assertSelectorTextContains('.flash--error', 'We already received this inquiry.');

        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertCount(1, $em->getRepository(ContactInquiry::class)->findBy(['email' => 'same@example.com']));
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
    }
}
