<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\EmployeeAccountType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminAccountController extends AbstractController
{
    public function __construct(
        private readonly AdminView $adminView,
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    #[Route('/admin-panel/accounts', name: 'admin_accounts', methods: ['GET'])]
    public function index(): Response
    {
        return $this->adminView->render('admin/accounts.html.twig', 'accounts', [
            'accounts' => $this->users->findForManagement(),
        ]);
    }

    #[Route('/admin-panel/accounts/new', name: 'admin_account_new', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $account = new User();
        $account->setRole(User::ROLE_EMPLOYEE);
        $form = $this->createForm(EmployeeAccountType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->applyAccount($form, $account, true, false)) {
            $this->entityManager->persist($account);
            $this->entityManager->flush();
            $this->addFlash('success', 'Employee account created.');

            return $this->redirectToRoute('admin_accounts');
        }

        return $this->accountFormResponse($form, 'New employee', true, false);
    }

    #[Route('/admin-panel/accounts/{id}/edit', name: 'admin_account_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(User $account, Request $request): Response
    {
        if (!$account->isEmployee() && !$account->isAdmin()) {
            throw $this->createNotFoundException();
        }

        $requireCurrentPassword = $this->isCurrentUser($account);
        $form = $this->createForm(EmployeeAccountType::class, ['username' => $account->getUsername()], [
            'password_required' => false,
            'require_current_password' => $requireCurrentPassword,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->applyAccount($form, $account, false, $requireCurrentPassword)) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Account updated.');

            return $this->redirectToRoute('admin_accounts');
        }

        return $this->accountFormResponse($form, 'Edit account', false, $requireCurrentPassword);
    }

    #[Route('/admin-panel/accounts/{id}/suspend', name: 'admin_account_suspend', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function suspend(User $account, Request $request): Response
    {
        $this->guardManagedAccount($account, $request, 'suspend-account-'.$account->getId());
        if ($this->isCurrentUser($account)) {
            $this->addFlash('success', 'You cannot suspend the account you are using.');

            return $this->redirectToRoute('admin_accounts');
        }

        $account->setSuspended(!$account->isSuspended());
        $this->entityManager->flush();
        $this->addFlash('success', $account->isSuspended() ? 'Account suspended.' : 'Account restored.');

        return $this->redirectToRoute('admin_accounts');
    }

    #[Route('/admin-panel/accounts/{id}/delete', name: 'admin_account_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(User $account, Request $request): Response
    {
        $this->guardManagedAccount($account, $request, 'delete-account-'.$account->getId());
        if ($this->isCurrentUser($account)) {
            $this->addFlash('success', 'You cannot delete the account you are using.');

            return $this->redirectToRoute('admin_accounts');
        }

        $this->entityManager->remove($account);
        $this->entityManager->flush();
        $this->addFlash('success', 'Account deleted.');

        return $this->redirectToRoute('admin_accounts');
    }

    private function accountFormResponse(FormInterface $form, string $heading, bool $passwordRequired, bool $requireCurrentPassword): Response
    {
        $response = $this->adminView->render('admin/account_form.html.twig', 'accounts', [
            'heading' => $heading,
            'accountForm' => $form->createView(),
            'cancelPath' => $this->generateUrl('admin_accounts'),
            'passwordRequired' => $passwordRequired,
            'requireCurrentPassword' => $requireCurrentPassword,
        ]);
        if ($form->isSubmitted()) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $response;
    }

    private function applyAccount(FormInterface $form, User $account, bool $creating, bool $requireCurrentPassword): bool
    {
        $username = trim((string) $form->get('username')->getData());
        $existing = $this->users->findOneByUsername($username);
        if ($existing instanceof User && $existing->getId() !== $account->getId()) {
            $form->get('username')->addError(new FormError('That username is already in use.'));

            return false;
        }

        $password = (string) $form->get('password')->getData();
        $confirm = (string) $form->get('confirmPassword')->getData();
        if ($requireCurrentPassword && '' !== $password) {
            $currentPassword = (string) $form->get('currentPassword')->getData();
            if ('' === $currentPassword) {
                $form->get('currentPassword')->addError(new FormError('Enter your current password.'));

                return false;
            }
            if (!$this->passwordHasher->isPasswordValid($account, $currentPassword)) {
                $form->get('currentPassword')->addError(new FormError('Current password is not correct.'));

                return false;
            }
        }
        if ('' !== $password && mb_strlen($password) < 12) {
            $form->get('password')->addError(new FormError('Use at least 12 characters.'));

            return false;
        }
        if ($password !== $confirm) {
            $form->get('confirmPassword')->addError(new FormError('The passwords do not match.'));

            return false;
        }
        if ($creating && '' === $password) {
            $form->get('password')->addError(new FormError('Enter a password.'));

            return false;
        }

        $account->setUsername($username);
        if ('' !== $password) {
            $account->setPassword($this->passwordHasher->hashPassword($account, $password));
        }

        return true;
    }

    private function guardManagedAccount(User $account, Request $request, string $tokenId): void
    {
        if (!$account->isEmployee() && !$account->isAdmin()) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
    }

    private function isCurrentUser(User $account): bool
    {
        $current = $this->getUser();

        return $current instanceof User && $current->getId() === $account->getId();
    }
}
