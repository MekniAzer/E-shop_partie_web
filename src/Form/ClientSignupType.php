<?php
// src/Form/ClientSignupType.php

namespace App\Form;

use App\Entity\Client;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\{
    TextType, EmailType, TelType, PasswordType, CheckboxType
};
use Symfony\Component\Validator\Constraints as Assert;

class ClientSignupType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstname', TextType::class, [
                'label' => false,
                'required' => true,
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('lastname', TextType::class, [
                'label' => false,
                'required' => true,
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('email', EmailType::class, [
                'label' => false,
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Email(),
                ],
            ])
            ->add('address', TextType::class, [       // ← matches $address in entity
                'label' => false,
                'required' => true,
                'constraints' => [new Assert\NotBlank()],
            ])
            ->add('phone', TelType::class, [
                'label' => false,
                'required' => false,
            ])
            ->add('plainPassword', PasswordType::class, [   // ← not mapped
                'mapped' => false,
                'label' => false,
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(['min' => 6]),
                ],
            ])
            ->add('terms', CheckboxType::class, [
                'mapped' => false,
                'label' => false,
                'required' => true,
                'constraints' => [new Assert\IsTrue(message: 'Vous devez accepter les conditions.')],
            ])
            ->add('newsletter', CheckboxType::class, [
                'mapped' => false,
                'label' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Client::class,
            'csrf_token_id' => 'app_signup',
        ]);
    }
}