<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class TripType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('vehicle', EntityType::class, ['label' => 'Véhicule', 'class' => Vehicle::class, 'choice_label' => 'model', 'query_builder' => fn (EntityRepository $r) => $r->createQueryBuilder('v')->where('v.owner = :owner')->setParameter('owner', $options['owner'])])
            ->add('seats', IntegerType::class, ['label' => 'Places proposées', 'constraints' => [new Assert\NotNull(), new Assert\Range(min: 1, max: 8)]])
            ->add('description', TextareaType::class, ['label' => 'Informations pratiques', 'required' => false, 'empty_data' => '', 'constraints' => [new Assert\Length(max: 500)]])
            ->add('stops', CollectionType::class, ['label' => false, 'entry_type' => StopType::class, 'allow_add' => true, 'allow_delete' => true, 'prototype' => true, 'constraints' => [new Assert\Count(min: 2, max: 8)], 'entry_options' => ['label' => false]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('owner')->setAllowedTypes('owner', User::class);
    }
}
