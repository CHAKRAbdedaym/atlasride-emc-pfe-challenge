<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Vehicle;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class VehicleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $o): void
    {
        $b->add('model', TextType::class, ['label' => 'Modèle'])->add('color', TextType::class, ['label' => 'Couleur'])->add('seats', IntegerType::class, ['label' => 'Places passagers (hors conducteur)']);
    }

    public function configureOptions(OptionsResolver $r): void
    {
        $r->setDefaults(['data_class' => Vehicle::class]);
    }
}
