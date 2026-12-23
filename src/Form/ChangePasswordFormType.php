<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotCompromisedPassword;
use Symfony\Component\Validator\Constraints\PasswordStrength;

/**
 * Nouveau mot de passe : mêmes règles qu'à l'inscription.
 */
class ChangePasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                'first_options' => [
                    'label' => 'Nouveau mot de passe',
                    'help' => 'Au moins 12 caractères. Mélangez lettres, chiffres et symboles.',
                    'attr' => ['autocomplete' => 'new-password'],
                    'constraints' => [
                        new NotBlank(message: 'Veuillez saisir un mot de passe.'),
                        new Length(
                            min: 12,
                            max: 4096,
                            minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                        ),
                        new PasswordStrength(
                            minScore: PasswordStrength::STRENGTH_MEDIUM,
                            message: 'Ce mot de passe est trop faible.',
                        ),
                        new NotCompromisedPassword(
                            message: 'Ce mot de passe est apparu dans une fuite de données. Choisissez-en un autre.',
                            skipOnError: true,
                        ),
                    ],
                ],
                'second_options' => [
                    'label' => 'Confirmez le nouveau mot de passe',
                    'help' => 'Retapez le mot de passe (le copier-coller est désactivé).',
                    'attr' => [
                        'autocomplete' => 'new-password',
                        'data-pas-de-collage' => 'true',
                    ],
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
