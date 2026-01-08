<?php
// src/Form/ForgotPasswordFormType.php

namespace App\Form;

use App\Entity\Client;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Validator\Constraints as Assert;

class ForgotPasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => false,
                'mapped' => true,
                'attr' => [
                    'placeholder' => 'votre@email.com',
                    'class' => 'w-full px-4 py-2 border border-gray-300 rounded-lg form-input focus:outline-none'
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Veuillez entrer votre email.']),
                    new Assert\Email(['message' => 'Email invalide.']),
                ],
            ])
            ->add('_token', HiddenType::class, [
                'mapped' => false,
                'data' => $options['csrf_token'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Client::class,  // BIND TO CLIENT
            'csrf_token_id' => 'forgot_password',
        ]);
        $resolver->setRequired('csrf_token');
        $resolver->setAllowedTypes('csrf_token', 'string');
    }
}