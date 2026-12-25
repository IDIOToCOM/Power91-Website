<?php

namespace App\Controller;

use App\Dto\ContactMessage;
use App\Entity\ContactInquiry;
use App\Form\ContactType;
use App\Repository\ContactInquiryRepository;
use App\Station\ContactSpamGuard;
use App\Station\FacebookLiveLookup;
use App\Station\StationBoard;
use App\Station\StationCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    public function __construct(
        private readonly StationBoard $board,
        private readonly FacebookLiveLookup $facebookLive,
        private readonly MailerInterface $mailer,
        private readonly EntityManagerInterface $entityManager,
        private readonly ContactInquiryRepository $inquiries,
        private readonly ContactSpamGuard $spamGuard,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(RADIO_STREAM_URL)%')]
        private readonly string $streamUrl,
        #[Autowire('%env(CONTACT_ADS_INBOX)%')]
        private readonly string $inbox,
    ) {
    }

    #[Route('/contact', name: 'contact', methods: ['GET', 'POST'])]
    public function contact(Request $request): Response
    {
        $message = new ContactMessage();
        $form = $this->createForm(ContactType::class, $message);
        $form->handleRequest($request);

        if ($request->isMethod('GET')) {
            $this->spamGuard->markFormOpened();
        }

        if ($form->isSubmitted()) {
            if ($this->spamGuard->isHoneypotFilled($form->get('website')->getData())) {
                $this->spamGuard->noteBotAttempt($request->getClientIp());
                $this->spamGuard->clearFormOpened();
                $this->logger->warning('Contact inquiry blocked by the bot trap.', [
                    'ip' => $request->getClientIp(),
                ]);
                $this->addFlash('success', 'Got it. We will follow up about your advertising inquiry.');

                return $this->redirectToRoute('contact');
            }

            if ($this->spamGuard->isTooFast()) {
                $this->logger->warning('Contact inquiry blocked because it was sent too quickly.', [
                    'ip' => $request->getClientIp(),
                ]);
                $this->addFlash('error', 'Please take a moment to review your inquiry, then send it again.');

                return $this->renderContact($form);
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $name = (string) $message->name;
            $submitterEmail = (string) $message->email;
            $inquiry = (string) $message->message;

            if ($this->inquiries->hasRecentDuplicate($submitterEmail, $inquiry, new \DateTimeImmutable('-1 hour'))) {
                $this->logger->warning('Contact inquiry blocked as a duplicate.', [
                    'ip' => $request->getClientIp(),
                ]);
                $this->addFlash('error', 'We already received this inquiry. We will follow up soon.');

                return $this->redirectToRoute('contact');
            }

            if (!$this->spamGuard->acceptSubmission($request->getClientIp(), $submitterEmail)) {
                $this->logger->warning('Contact inquiry blocked by the rate limit.', [
                    'ip' => $request->getClientIp(),
                ]);
                $this->addFlash('error', 'Please wait a while before sending another inquiry.');

                return $this->redirectToRoute('contact');
            }

            $emailContext = [
                'name' => $name,
                'email' => $submitterEmail,
                'message' => $inquiry,
            ];

            $this->entityManager->persist(new ContactInquiry($name, $submitterEmail, $inquiry));
            $this->entityManager->flush();
            $this->spamGuard->clearFormOpened();

            $email = (new Email())
                ->from(new Address('studio@power91.local', StationCatalog::NAME))
                ->replyTo(new Address($submitterEmail, $name))
                ->to($this->inbox)
                ->subject(sprintf('New Advertising Inquiry – %s', $name))
                ->text($this->renderView('emails/advertising_inquiry.txt.twig', $emailContext))
                ->html($this->renderView('emails/advertising_inquiry.html.twig', $emailContext))
            ;

            try {
                $this->mailer->send($email);
            } catch (TransportExceptionInterface $exception) {
                $this->logger->error('Advertising inquiry was saved, but the email could not be sent.', [
                    'exception' => $exception,
                ]);
            }

            $this->addFlash('success', 'Got it. We will follow up about your advertising inquiry.');

            return $this->redirectToRoute('contact');
        }

        $response = $this->renderContact($form);

        if ($form->isSubmitted() && !$form->isValid()) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $response;
    }

    private function renderContact(FormInterface $form): Response
    {
        return $this->render('station/contact.html.twig', [
            'form' => $form,
            'onAir' => $this->board->onAir(),
            'streamUrl' => $this->streamUrl,
            'facebookLive' => null,
            'facebookPageUrl' => $this->facebookLive->pageUrl(),
            'stationName' => StationCatalog::NAME,
            'stationTagline' => StationCatalog::TAGLINE,
            'stationCity' => StationCatalog::CITY,
            'studioLine' => StationCatalog::STUDIO_LINE,
            'textLine' => StationCatalog::TEXT_LINE,
            'studioAddress' => StationCatalog::STUDIO_ADDRESS,
            'studioHours' => StationCatalog::STUDIO_HOURS,
            'stationTimezone' => StationCatalog::TIMEZONE,
            'timezoneLabel' => StationCatalog::TIMEZONE_LABEL,
        ]);
    }
}
