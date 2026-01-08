<?php
// src/Form/ResetPasswordFormType.php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\{
    PasswordType,
    RepeatedType,
    HiddenType
};
use Symfony\Component\Validator\Constraints as Assert;

class ResetPasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'Les mots de passe doivent correspondre.',
                'required' => true,
                'first_options' => [
                    'label' => false,
                    'attr' => [
                        'placeholder' => 'Nouveau mot de passe',
                        'class' => 'w-full px-4 py-2 border border-gray-300 rounded-lg form-input focus:outline-none',
                    ],
                    'constraints' => [
                        new Assert\NotBlank(['message' => 'Veuillez entrer un mot de passe.']),
                        new Assert\Length([
                            'min' => 8,
                            'minMessage' => 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                        ]),
                        new Assert\Regex([
                            'pattern' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/',
                            'message' => 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre.',
                        ]),
                    ],
                ],
                'second_options' => [
                    'label' => false,
                    'attr' => [
                        'placeholder' => 'Confirmer le mot de passe',
                        'class' => 'w-full px-4 py-2 border border-gray-300 rounded-lg form-input focus:outline-none',
                    ],
                ],
                'mapped' => false, // We handle it manually
            ])
            ->add('_token', HiddenType::class, [
                'mapped' => false,
                'data' => $options['csrf_token'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'csrf_token_id' => 'reset_password',
        ]);
        $resolver->setRequired('csrf_token');
        $resolver->setAllowedTypes('csrf_token', 'string');
    }
}