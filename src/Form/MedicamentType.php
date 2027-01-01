<?php

namespace App\Form;

use App\Entity\Medicament;
use App\Enum\Allergie;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MedicamentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder

            ->add('designation', TextType::class, ['label' => 'Désignation', 'empty_data' => ''])
            ->add('dci', TextType::class, ['label' => 'DCI', 'required' => false])
            ->add('dosage', TextType::class, ['required' => false])
            ->add('forme', TextType::class, ['required' => false])
            ->add('description', TextareaType::class, ['required' => false])
            ->add('contreIndications', EnumType::class, [
                'class' => Allergie::class,
                'choice_label' => fn (Allergie $a) => $a->libelle(),
                'label' => 'Contre-indications',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('imageFile', \Symfony\Component\Form\Extension\Core\Type\FileType::class, [
                'label' => 'Image (JPG, PNG ou WebP, 2 Mo max)',
                'mapped' => false,
                'required' => false,
                'constraints' => [new \Symfony\Component\Validator\Constraints\Image(
                    maxSize: '2M',
                    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                )],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Medicament::class]);
    }
}