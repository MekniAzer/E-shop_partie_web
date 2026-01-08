<?php
// src/Form/LoginFormType.php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\{
    EmailType,
    PasswordType,
    CheckboxType,
    HiddenType
};
use Symfony\Component\Validator\Constraints as Assert;

class LoginFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Email = _username for Symfony
            ->add('_username', EmailType::class, [
                'label' => false,
                'attr' => [
                    'placeholder' => 'votre@email.com',
                    'class' => 'w-full px-4 py-2 border border-gray-300 rounded-lg form-input focus:outline-none',
                ],
                'mapped' => false,
                'data' => $options['last_username'] ?? '',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Veuillez entrer votre email.']),
                    new Assert\Email(['message' => 'Veuillez entrer un email valide.']),
                ],
            ])

            // Password = _password
            ->add('_password', PasswordType::class, [
                'label' => false,
                'attr' => [
                    'placeholder' => '••••••••',
                    'class' => 'w-full px-4 py-2 border border-gray-300 rounded-lg form-input focus:outline-none pr-10',
                ],
                'mapped' => false,
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Veuillez entrer votre mot de passe.']),
                ],
            ])

            // Remember me
            ->add('_remember_me', CheckboxType::class, [
                'label' => 'Se souvenir de moi',
                'required' => false,
                'mapped' => false,
            ])

            // CSRF Token
            ->add('_csrf_token', HiddenType::class, [
                'mapped' => false,
                'data' => $options['csrf_token'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'csrf_protection' => true,
            'csrf_field_name' => '_csrf_token',
            'csrf_token_id' => 'authenticate',
        ]);

        $resolver->setRequired(['csrf_token', 'last_username']);
        $resolver->setAllowedTypes('csrf_token', 'string');
        $resolver->setAllowedTypes('last_username', ['string', 'null']);
    }
}