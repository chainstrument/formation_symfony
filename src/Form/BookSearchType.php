<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('q', TextType::class, [
                'label' => 'Title',
                'required' => false,
            ])
            ->add('author', TextType::class, [
                'label' => 'Author',
                'required' => false,
            ])
            ->add('available', ChoiceType::class, [
                'label' => 'Availability',
                'required' => false,
                'placeholder' => 'All',
                'choices' => [
                    'Available' => true,
                    'Unavailable' => false,
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET', 
            'csrf_protection' => false,
        ]);
    }
 
}
