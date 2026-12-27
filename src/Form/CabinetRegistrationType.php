<?php

namespace App\Form;

use App\Entity\Specialite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CabinetRegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Données du compte (User)
            ->add('email', EmailType::class, [
                'label' => 'Email professionnel',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Email(),
                ],
            ])
            ->add('nomUser', TextType::class, [
                'label' => 'Votre nom',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 2, max: 100),
                ],
            ])
            ->add('prenomUser', TextType::class, [
                'label' => 'Votre prénom',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 2, max: 100),
                ],
            ])
            ->add('password', PasswordType::class, [
                'label' => 'Mot de passe',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 8),
                ],
            ])

            // Données du Cabinet
            ->add('nomCabinet', TextType::class, [
                'label' => 'Nom du cabinet',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 3, max: 150),
                ],
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 100),
                ],
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse complète',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 255),
                ],
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Téléphone',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 20),
                ],
            ])
            ->add('numero_ordre', TextType::class, [
                'label' => "Numéro d'ordre du conseil",
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(max: 50),
                ],
            ])
            ->add('specialite', EntityType::class, [
                'class' => Specialite::class,
                'choice_label' => 'nom',
                'label' => 'Spécialité médicale',
                'placeholder' => 'Choisir une spécialité',
                'constraints' => [
                    new Assert\NotBlank(),
                ],
            ])

            // Fichiers téléversés
            ->add('logo', FileType::class, [
                'label' => 'Logo du cabinet (Image)',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new Assert\File([
                        'maxSize' => '2M',
                        'mimeTypes' => ['image/jpeg', 'image/png'],
                        'mimeTypesMessage' => 'Merci de déposer une image JPEG ou PNG.',
                    ]),
                ],
            ])
            ->add('justificatif', FileType::class, [
                'label' => 'Justificatif officiel (PDF)',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new Assert\File([
                        'maxSize' => '5M',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Merci de déposer un fichier PDF.',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}