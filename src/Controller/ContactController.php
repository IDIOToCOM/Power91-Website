<?php

namespace App\Controller;

use App\Dto\ContactMessage;
use App\Form\ContactType;
use App\Station\FacebookLiveLookup;
use App\Station\StationBoard;
use App\Station\StationCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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

        if ($form->isSubmitted() && $form->isValid()) {
            $name = (string) $message->name;
            $submitterEmail = (string) $message->email;
            $inquiry = (string) $message->message;

            $textBody = implode("\n", [
                'Name: '.$name,
                'Email: '.$submitterEmail,
                '',
                'Message:',
                $inquiry,
            ]);
            $htmlBody = sprintf(
                '<p><strong>Name:</strong> %s</p><p><strong>Email:</strong> %s</p><p><strong>Message:</strong></p><p>%s</p>',
                htmlspecialchars($name, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars($submitterEmail, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
                nl2br(htmlspecialchars($inquiry, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'), false),
            );

            $email = (new Email())
                ->from(new Address('studio@power91.local', StationCatalog::NAME))
                ->replyTo(new Address($submitterEmail, $name))
                ->to($this->inbox)
                ->subject(sprintf('[Power 91] Advertising inquiry from %s', $name))
                ->text($textBody)
                ->html($htmlBody)
            ;

            $this->mailer->send($email);
            $this->addFlash('success', 'Got it. We will follow up about your advertising inquiry.');

            return $this->redirectToRoute('contact');
        }

        $response = $this->render('station/contact.html.twig', [
            'form' => $form,
            'onAir' => $this->board->onAir(),
            'streamUrl' => $this->streamUrl,
            'facebookLive' => $this->facebookLive->current(),
            'facebookPageUrl' => $this->facebookLive->pageUrl(),
            'stationName' => StationCatalog::NAME,
            'stationTagline' => StationCatalog::TAGLINE,
            'stationCity' => StationCatalog::CITY,
            'studioLine' => StationCatalog::STUDIO_LINE,
            'studioAddress' => StationCatalog::STUDIO_ADDRESS,
            'studioHours' => StationCatalog::STUDIO_HOURS,
            'stationTimezone' => StationCatalog::TIMEZONE,
            'timezoneLabel' => StationCatalog::TIMEZONE_LABEL,
        ]);

        if ($form->isSubmitted() && !$form->isValid()) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $response;
    }
}
