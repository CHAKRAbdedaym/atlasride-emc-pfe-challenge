<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\City;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

final class StopType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('city', EntityType::class, ['class' => City::class, 'choice_label' => 'name', 'label' => 'Ville', 'placeholder' => 'Choisir une ville'])
            ->add('departsAt', DateTimeType::class, ['label' => 'Horaire (Maroc)', 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC', 'view_timezone' => 'Africa/Casablanca', 'constraints' => [new Assert\NotNull()]])
            ->add('priceToNext', MoneyType::class, ['label' => 'Prix jusqu’à l’étape suivante (MAD / place)', 'currency' => 'MAD', 'divisor' => 100, 'input' => 'integer', 'constraints' => [new Assert\NotNull(), new Assert\Range(min: 0, max: 500000)]]);
    }
}
