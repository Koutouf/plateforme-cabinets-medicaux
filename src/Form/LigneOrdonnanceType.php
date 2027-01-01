<?php

namespace App\Form;

use App\Entity\LigneOrdonnance;
use App\Entity\Medicament;
use App\Enum\Repas;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LigneOrdonnanceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('medicament', EntityType::class, [
                'class' => Medicament::class,
                'choices' => $options['medicaments'],
                'choice_label' => 'designation',
                'label' => 'Médicament',
                'placeholder' => 'Choisir',
            ])
            ->add('qteParJour', IntegerType::class, ['label' => 'Quantité par jour'])
            ->add('dureeJours', IntegerType::class, ['label' => 'Durée (jours)'])
            ->add('repas', EnumType::class, [
                'class' => Repas::class,
                'choice_label' => fn (Repas $r) => ucfirst(strtolower($r->name)),
                'placeholder' => 'Choisir',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LigneOrdonnance::class, 'medicaments' => []]);
    }
}