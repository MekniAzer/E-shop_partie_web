<?php

namespace App\Security;

use App\Entity\Admin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class AdminLoginAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'admin_login';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * Supporte uniquement les requêtes POST sur la route admin_login
     */
    public function supports(Request $request): bool
    {
        return self::LOGIN_ROUTE === $request->get('_route') && $request->isMethod('POST');
    }

    /**
     * Redirection en cas d'accès direct à une page protégée sans être connecté
     */
    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }

    public function authenticate(Request $request): Passport
    {
        $email = $request->request->get('email', '');
        $password = $request->request->get('password', '');
        $csrfToken = $request->request->get('_csrf_token', '');

        // Sauvegarde le dernier email saisi (pour pré-remplir le champ)
        $request->getSession()->set('security.last_username', $email);

        return new Passport(
            new UserBadge($email, function ($identifier) {
                $admin = $this->entityManager->getRepository(Admin::class)->findOneBy(['email' => $identifier]);

                if (!$admin) {
                    throw new CustomUserMessageAuthenticationException('Identifiants admin incorrects.');
                }

                return $admin;
            }),
            new PasswordCredentials($password),
            [
                new CsrfTokenBadge('authenticate_admin', $csrfToken),
                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // Redirection vers le dashboard admin après connexion réussie
        return new RedirectResponse($this->urlGenerator->generate('admin_dashboard'));
    }
}