<?php

namespace App\Form;

use App\Entity\LostFoundItem;
use App\Station\LostFoundCatalog;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

final class LostFoundItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('kind', ChoiceType::class, [
                'label' => 'Listing type',
                'choices' => LostFoundCatalog::kindChoices(),
                'help' => 'Reported lost: the station does not have the item. Found at the station: it is in your custody.',
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'Category',
                'choices' => LostFoundCatalog::categoryChoices(),
            ])
            ->add('title', TextType::class, [
                'label' => 'Title',
                'help' => 'English or Bisaya. Do not put the caller’s phone or full name here.',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 4],
                'help' => 'Optional. English or Bisaya.',
            ])
            ->add('area', TextType::class, [
                'label' => 'Area',
                'required' => false,
                'help' => 'Optional. A general place is enough, for example “near the boulevard”. English or Bisaya.',
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Photo (optional)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(maxSize: '4M'),
                ],
            ])
            ->add('reportedAt', DateTimeType::class, [
                'label' => 'Date reported to the station',
                'widget' => 'single_text',
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => [
                    'Active on the website' => LostFoundItem::STATUS_ACTIVE,
                    'Resolved' => LostFoundItem::STATUS_RESOLVED,
                    'Archived' => LostFoundItem::STATUS_ARCHIVED,
                ],
                'help' => 'Only active, published listings appear on the public page.',
            ])
            ->add('published', CheckboxType::class, [
                'label' => 'Published on the public site',
                'required' => false,
            ])
            ->add('internalNotes', TextareaType::class, [
                'label' => 'Internal notes',
                'required' => false,
                'attr' => ['rows' => 3],
                'help' => 'Desk only. Caller name, phone, shelf, or claim details stay off the website.',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LostFoundItem::class,
        ]);
    }
}