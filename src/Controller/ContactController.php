<?php
// src/Controller/ContactController.php

namespace App\Controller;

use App\Entity\ContactMessage;
use App\Form\ContactType;
use App\Repository\WishlistRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Annotation\Route;

class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact')]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        MailerInterface $mailer,
        WishlistRepository $wishlistRepository,
        SessionInterface $session
    ): Response {
        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);
        $cartCount = array_sum(array_column($session->get('cart', []), 'quantity'));

        // COMPTEUR WISHLIST + IDs des produits dans la wishlist
        $wishlistCount = 0;
        $wishlistProductIds = [];

        if ($this->getUser()) {
            $wishlistCount = $wishlistRepository->countByClient($this->getUser());
            $wishlistProductIds = $wishlistRepository->createQueryBuilder('w')
                ->select('p.id')
                ->join('w.product', 'p')
                ->where('w.client = :client')
                ->setParameter('client', $this->getUser())
                ->getQuery()
                ->getResult();
            $wishlistProductIds = array_column($wishlistProductIds, 'id');
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // 1. Sauvegarder en base de données
            $contactMessage = new ContactMessage();
            $contactMessage->setName($data['name']);
            $contactMessage->setEmail($data['email']);
            $contactMessage->setSubject($data['subject']);
            $contactMessage->setMessage($data['message']);
            $contactMessage->setIsRead(false);

            $em->persist($contactMessage);
            $em->flush();

            // 2. Envoyer l'email de notification
            $email = (new Email())
                ->from('no-reply@eshoppro.tn')
                ->to('contact@eshoppro.tn')
                ->replyTo($data['email'])
                ->subject('[NOUVEAU MESSAGE] ' . $data['subject'])
                // Dans ton ContactController, cette ligne marche parfaitement :
                ->html($this->renderView('emails/contact.html.twig', [
                    'data' => $data,
                    'messageId' => $contactMessage->getId()
                ]));

            $mailer->send($email);

            $this->addFlash('success', 'Merci ! Votre message a été envoyé et enregistré. Nous vous répondons sous 24h !');

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact/index.html.twig', [
            'cart_count'           => $cartCount,
            'wishlist_count'       => $wishlistCount,
            'wishlist_product_ids' => $wishlistProductIds,
            'form' => $form->createView(),

        ]);
    }
}