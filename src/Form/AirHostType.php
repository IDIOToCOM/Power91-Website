<?php

namespace App\Form;

use App\Entity\AirHost;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

final class AirHostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Name'])
            ->add('role', TextType::class, ['label' => 'Role'])
            ->add('showName', TextType::class, ['label' => 'Show'])
            ->add('initials', TextType::class, [
                'label' => 'Call signs',
            ])
            ->add('cardNumber', IntegerType::class, [
                'label' => 'Number',
                'attr' => ['min' => 0, 'max' => 99, 'inputmode' => 'numeric'],
                'help' => 'Shown large on the public team card, in the color you pick.',
            ])
            ->add('accent', ColorType::class, ['label' => 'Color'])
            ->add('imageFile', FileType::class, [
                'label' => 'Photo',
                'mapped' => false,
                'required' => false,
                'help' => 'JPG, PNG, WebP, or GIF. Shown on the public team page. Leave empty to keep the current photo.',
                'constraints' => [
                    new File(maxSize: '4M'),
                ],
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Bio',
                'attr' => ['rows' => 5],
            ])
        ;

        if ($options['has_photo']) {
            $builder->add('removePhoto', CheckboxType::class, [
                'label' => 'Remove the current photo',
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AirHost::class,
            'has_photo' => false,
        ]);
        $resolver->setAllowedTypes('has_photo', 'bool');
    }
}
