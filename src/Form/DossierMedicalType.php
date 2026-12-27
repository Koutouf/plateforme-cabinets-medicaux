<?php

namespace App\Form;

use App\Entity\DossierMedical;
use App\Entity\User;
use App\Enum\Allergie;
use App\Enum\GroupeSanguin;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;

class DossierMedicalType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (null !== $options['patients']) {
            $builder->add('patient', EntityType::class, [
                'class' => User::class,
                'choices' => $options['patients'],
                'choice_label' => 'nomComplet',
                'placeholder' => 'Choisir',
                'constraints' => [new NotNull()],
            ]);
        }

        $builder
            ->add('groupeSanguin', EnumType::class, [
                'class' => GroupeSanguin::class,
                'choice_label' => fn (GroupeSanguin $g) => $g->value,
                'label' => 'Groupe sanguin',
                'placeholder' => 'Inconnu',
                'required' => false,
            ])
            ->add('allergies', EnumType::class, [
                'class' => Allergie::class,
                'choice_label' => fn (Allergie $a) => $a->libelle(),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('poids', NumberType::class, ['label' => 'Poids (kg)', 'required' => false])
            ->add('taille', NumberType::class, ['required' => false])
            ->add('antecedentsMedicaux', TextareaType::class, ['label' => 'Antécédents médicaux', 'required' => false])
            ->add('traitementsEnCours', TextareaType::class, ['label' => 'Traitements en cours', 'required' => false])
            ->add('facteursRisque', TextareaType::class, ['label' => 'Facteurs de risque', 'required' => false])
            ->add('notes', TextareaType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DossierMedical::class, 'patients' => null]);
    }
}
