<?php
// src/Controller/AuthController.php

namespace App\Controller;

use App\Entity\Admin;
use App\Entity\Client;
use App\Form\ClientSignupType;
use App\Form\LoginFormType;
use App\Form\ResetPasswordFormType;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use App\Form\ForgotPasswordFormType;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Validator\ValidatorInterface;

class AuthController extends AbstractController
{

    #[Route('/admin/login', name: 'admin_login', methods: ['GET', 'POST'])]
    public function adminLogin(AuthenticationUtils $authUtils): Response
    {
        if ($this->getUser() instanceof Admin) {
            return $this->redirectToRoute('admin_dashboard');
        }

        $error = $authUtils->getLastAuthenticationError();
        $lastUsername = $authUtils->getLastUsername();

        return $this->render('auth/admin_login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }
    // ==================== LOGIN ====================
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $error = $authUtils->getLastAuthenticationError();
        $lastUsername = $authUtils->getLastUsername();

        return $this->render('auth/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    // ==================== SIGNUP WITH EMAIL VERIFICATION ====================
    #[Route('/signup', name: 'app_signup', methods: ['GET', 'POST'])]
    public function signup(
        Request $request,
        UserPasswordHasherInterface $hasher,
        ClientRepository $clientRepository,
        EntityManagerInterface $em,
        MailerInterface $mailer,
        UrlGeneratorInterface $urlGenerator
    ): Response {
        $client = new Client();
        $form = $this->createForm(ClientSignupType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $confirm = $request->request->get('confirm-password');
            $plain = $form->get('plainPassword')->getData();

            if ($confirm !== $plain) {
                $this->addFlash('error', 'Les mots de passe ne correspondent pas.');
            } elseif ($form->isValid()) {
                // Hash password
                $hashed = $hasher->hashPassword($client, $plain);
                $client->setPassword($hashed);

                // EMAIL VERIFICATION
                $token = bin2hex(random_bytes(32));
                $client->setVerificationToken($token);
                $client->setIsVerified(false); // Block login until verified

                $em->persist($client);
                $em->flush();

                // Send verification email
                $verifyUrl = $urlGenerator->generate(
                    'app_verify_email',
                    ['token' => $token],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );

                $email = (new Email())
                    ->from('no-reply@eshop-pro.com')
                    ->to($client->getEmail())
                    ->subject('Confirmez votre compte - E-Shop Pro')
                    ->html($this->renderView('emails/verify.html.twig', [
                        'client' => $client,
                        'verifyUrl' => $verifyUrl,
                    ]));

                try {
                    $mailer->send($email);
                    $this->addFlash('success', 'Inscription réussie ! Un email de confirmation a été envoyé.');
                } catch (\Exception $e) {
                    $this->addFlash('error', 'Inscription OK, mais erreur envoi email : ' . $e->getMessage());
                }

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('auth/signup.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // ==================== VERIFY EMAIL ====================
    #[Route('/verify/{token}', name: 'app_verify_email', methods: ['GET'])]
    public function verifyEmail(
        string $token,
        ClientRepository $clientRepository,
        EntityManagerInterface $em
    ): Response {
        $client = $clientRepository->findOneBy(['verificationToken' => $token]);

        if (!$client) {
            $this->addFlash('error', 'Lien de vérification invalide ou expiré.');
            return $this->redirectToRoute('app_login');
        }

        $client->setIsVerified(true);
        $client->setVerificationToken(null);
        $em->flush();

        $this->addFlash('success', 'Email confirmé ! Vous pouvez maintenant vous connecter.');
        return $this->redirectToRoute('app_login');
    }

    // ==================== FORGOT PASSWORD ====================
    #[Route('/forgot-password', name: 'app_forgot_password', methods: ['GET', 'POST'])]
    public function forgotPassword(
        Request $request,
        ClientRepository $clientRepository,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer,
        UrlGeneratorInterface $urlGenerator
    ): Response {
        $form = $this->createForm(ForgotPasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();
            $user = $clientRepository->findOneBy(['email' => $email]);

            if (!$user) {
                $this->addFlash('success', 'Si cette adresse existe, un lien a été envoyé.');
                return $this->redirectToRoute('app_forgot_password');
            }

            $resetToken = bin2hex(random_bytes(32));
            $expiresAt = (new \DateTime())->modify('+1 hour');

            $user->setResetToken($resetToken);
            $user->setResetTokenExpiresAt($expiresAt);
            $entityManager->flush();

            $resetUrl = $urlGenerator->generate(
                'app_reset_password',
                ['token' => $resetToken],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            $emailMessage = (new Email())
                ->from('no-reply@eshop-pro.com')
                ->to($email)
                ->subject('Réinitialisation - E-Shop Pro')
                ->html($this->renderView('emails/reset_password.html.twig', [
                    'user' => $user,
                    'resetUrl' => $resetUrl,
                    'expiresAt' => $expiresAt,
                ]));

            try {
                $mailer->send($emailMessage);
                $this->addFlash('success', 'Lien envoyé à ' . $email);
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur envoi : ' . $e->getMessage());
            }

            return $this->redirectToRoute('app_forgot_password');
        }

        return $this->render('auth/forgot_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // ==================== RESET PASSWORD ====================
    #[Route('/reset-password/{token}', name: 'app_reset_password', methods: ['GET', 'POST'])]
    public function resetPassword(
        string $token,
        Request $request,
        ClientRepository $clientRepository,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = $clientRepository->findOneBy(['resetToken' => $token]);

        if (!$user || !$user->isResetTokenValid()) {
            $this->addFlash('error', 'Lien invalide ou expiré.');
            return $this->redirectToRoute('app_forgot_password');
        }

        $form = $this->createForm(ResetPasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $user->setResetToken(null);
            $user->setResetTokenExpiresAt(null);
            $em->flush();

            $this->addFlash('success', 'Mot de passe réinitialisé !');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('auth/reset_password.html.twig', [
            'form' => $form->createView(),
            'token' => $token,
        ]);
    }

    // ==================== LOGOUT ====================
    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Intercepted by firewall.');
    }



    #[Route('/test-secure', name: 'test_secure', methods: ['GET'])]
    public function testSecure(): Response
    {
        return $this->json([
            'message' => 'You are logged in!',
            'user' => $this->getUser()?->getEmail()
        ]);
    }
}