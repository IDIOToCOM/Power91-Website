<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ContactInquiryRepository;
use App\Station\StationBoard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly StationBoard $board,
        private readonly ContactInquiryRepository $inquiries,
    ) {
    }

    #[Route('/admin-panel', name: 'admin_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $user = $this->getUser();
        if ($user instanceof User && ($user->isAdmin() || $user->isEmployee()) && !$user->isSuspended()) {
            return $this->redirectToRoute('admin_dashboard');
        }

        $authError = $authenticationUtils->getLastAuthenticationError();
        if ($authError instanceof CustomUserMessageAccountStatusException) {
            $errorMessage = $authError->getMessage();
        } elseif ($authError instanceof InvalidCsrfTokenException) {
            $errorMessage = 'The sign-in page expired. Refresh this page and try again.';
        } elseif ($authError instanceof TooManyLoginAttemptsAuthenticationException) {
            $errorMessage = 'Too many sign-in attempts. Wait a few minutes and try again.';
        } else {
            $errorMessage = 'Username or password is not correct.';
        }
        $response = $this->render('admin/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => null !== $authError,
            'errorMessage' => $errorMessage,
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    #[Route('/admin-panel/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_STAFF')]
    public function dashboard(): Response
    {
        return $this->board('admin/dashboard.html.twig', 'overview', [
            'recentInquiries' => $this->inquiries->findLatest(5),
        ]);
    }

    #[Route('/admin-panel/schedule', name: 'admin_schedule', methods: ['GET'])]
    #[IsGranted('ROLE_STAFF')]
    public function schedule(): Response
    {
        return $this->board('admin/schedule.html.twig', 'schedule', [
            'slots' => $this->board->slotRecords(),
        ]);
    }

    #[Route('/admin-panel/team', name: 'admin_team', methods: ['GET'])]
    #[IsGranted('ROLE_STAFF')]
    public function team(): Response
    {
        return $this->board('admin/team.html.twig', 'team', [
            'hosts' => $this->board->hostRecords(),
            'showLabels' => $this->board->showLabelsByHostId(),
        ]);
    }

    #[Route('/admin-panel/profile', name: 'admin_profile', methods: ['GET'])]
    #[IsGranted('ROLE_STAFF')]
    public function profile(): Response
    {
        return $this->board('admin/profile.html.twig', 'profile');
    }

    #[Route('/admin-panel/logout', name: 'admin_logout')]
    public function logout(): never
    {
        throw new \LogicException('The security firewall handles logout.');
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function board(string $template, string $section, array $extra = []): Response
    {
        return $this->adminView->render($template, $section, $extra);
    }
}
