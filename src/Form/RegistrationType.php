<?php

declare(strict_types=1);
namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\{AbstractType, FormBuilderInterface};
use Symfony\Component\Form\Extension\Core\Type\{EmailType, PasswordType, TextType};
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder,array $options): void
    {
        $builder->add('name',TextType::class,['label'=>'Nom affiché'])
            ->add('email',EmailType::class,['label'=>'Adresse email'])
            ->add('plainPassword',PasswordType::class,['label'=>'Mot de passe','mapped'=>false,'attr'=>['autocomplete'=>'new-password'],'constraints'=>[new Assert\NotBlank(),new Assert\Length(min:12,max:128)]]);
    }
    public function configureOptions(OptionsResolver $resolver): void { $resolver->setDefaults(['data_class'=>User::class]); }
}
