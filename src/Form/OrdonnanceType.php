<?php

namespace App\Form;

use App\Entity\Ordonnance;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrdonnanceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('examensPrescrits', TextareaType::class, ['label' => 'Examens prescrits', 'required' => false])
            ->add('remarques', TextareaType::class, ['required' => false])
            ->add('lignes', CollectionType::class, [
                'entry_type' => LigneOrdonnanceType::class,
                'entry_options' => ['medicaments' => $options['medicaments'], 'label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Ordonnance::class, 'medicaments' => []]);
    }
}