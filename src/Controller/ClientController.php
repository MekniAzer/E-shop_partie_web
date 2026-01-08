<?php

namespace App\Controller;

use App\Entity\Client;
use App\Form\ClientProfileType;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/compte')]
class ClientController extends AbstractController
{
    #[Route('/profil', name: 'client_profile')]
    public function profile(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher): Response
    {
        /** @var Client $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ClientProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Hash le nouveau mot de passe si modifié
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            $em->flush();

            $this->addFlash('success', 'Votre profil a été mis à jour avec succès !');
            return $this->redirectToRoute('client_profile');
        }

        return $this->render('client/profile.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/commandes', name: 'client_orders')]
    public function orders(CommandeRepository $commandeRepository): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // ON UTILISE LE REPOSITORY → PLUS PROPRE, PLUS PERFORMANT, PLUS FLEXIBLE
        $orders = $commandeRepository->findByClient($user);

        return $this->render('client/orders.html.twig', [
            'orders' => $orders,
        ]);
    }
}