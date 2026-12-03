<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\AdminProfileType;
use App\Repository\UserRepository;
use App\Station\StationBoard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;

final class AdminController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly StationBoard $board,
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly TokenStorageInterface $tokenStorage,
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
        $response = $this->render('admin/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => null !== $authError,
            'errorMessage' => $authError instanceof CustomUserMessageAccountStatusException
                ? $authError->getMessage()
                : 'Username or password is not correct.',
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    #[Route('/admin-panel/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_STAFF')]
    public function dashboard(): Response
    {
        return $this->board('admin/dashboard.html.twig', 'overview');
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
        ]);
    }

    #[Route('/admin-panel/profile', name: 'admin_profile', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STAFF')]
    public function profile(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(AdminProfileType::class, ['username' => $user->getUsername()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $currentPassword = (string) $form->get('currentPassword')->getData();
            if (!$this->passwordHasher->isPasswordValid($user, $currentPassword)) {
                $form->get('currentPassword')->addError(new \Symfony\Component\Form\FormError('Current password is not correct.'));
            } else {
                $username = strtolower(trim((string) $form->get('username')->getData()));
                $existing = $this->users->findOneByUsername($username);
                if ($existing instanceof User && $existing->getId() !== $user->getId()) {
                    $form->get('username')->addError(new \Symfony\Component\Form\FormError('That username is already in use.'));
                } else {
                    $newPassword = (string) $form->get('newPassword')->getData();
                    $confirmPassword = (string) $form->get('confirmPassword')->getData();
                    if ('' !== $newPassword && $newPassword !== $confirmPassword) {
                        $form->get('confirmPassword')->addError(new \Symfony\Component\Form\FormError('The new passwords do not match.'));
                    } else {
                        $user->setUsername($username);
                        if ('' !== $newPassword) {
                            $user->setPassword($this->passwordHasher->hashPassword($user, $newPassword));
                        }
                        $this->entityManager->flush();
                        $this->tokenStorage->setToken(new PostAuthenticationToken($user, 'main', $user->getRoles()));
                        $this->addFlash('success', 'Profile saved.');

                        return $this->redirectToRoute('admin_profile');
                    }
                }
            }
        }

        return $this->board('admin/profile.html.twig', 'profile', [
            'profileForm' => $form->createView(),
        ]);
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
