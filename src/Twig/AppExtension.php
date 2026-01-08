<?php
// src/Twig/AppExtension.php

namespace App\Twig;

use App\Entity\Wishlist;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppExtension extends AbstractExtension
{
    private $security;
    private $em;
    private $requestStack;

    public function __construct(Security $security, \Doctrine\ORM\EntityManagerInterface $em, RequestStack $requestStack)
    {
        $this->security = $security;
        $this->em = $em;
        $this->requestStack = $requestStack;
    }

    public function getGlobals(): array
    {
        $user = $this->security->getUser();
        $wishlistCount = 0;
        $cartCount = 0;

        if ($user) {
            // Compteur wishlist
            $wishlistCount = $this->em->getRepository(Wishlist::class)->count(['client' => $user]);

            // Compteur panier (session)
            $session = $this->requestStack->getCurrentRequest()?->getSession();
            if ($session) {
                $cart = $session->get('cart', []);
                $cartCount = array_sum(array_column($cart, 'quantity'));
            }
        }

        return [
            'wishlist_count' => $wishlistCount,
            'cart_count'     => $cartCount,
        ];
    }
    public function getFilters(): array
    {
        return [
            new TwigFilter('json_decode', [$this, 'jsonDecode']),
        ];
    }

    public function jsonDecode($json)
    {
        if ($json === null || $json === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        return (json_last_error() === JSON_ERROR_NONE) ? $decoded : [];
    }
}