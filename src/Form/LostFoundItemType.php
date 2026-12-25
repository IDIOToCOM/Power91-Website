<?php

namespace App\Form;

use App\Entity\LostFoundItem;
use App\Station\LostFoundCatalog;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

final class LostFoundItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => [
                    'LOST' => LostFoundItem::STATUS_ACTIVE,
                    'TURNED IN AT THE STATION' => LostFoundItem::STATUS_PICKUP,
                    'Archived' => LostFoundItem::STATUS_ARCHIVED,
                ],
                'help' => 'LOST means the station does not have the item. TURNED IN AT THE STATION means it is in your custody. Archived removes the listing from the site.',
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'Category',
                'choices' => LostFoundCatalog::categoryChoices(),
            ])
            ->add('title', TextType::class, [
                'label' => 'Title',
                'help' => 'English or Bisaya. Do not put the caller’s phone here.',
            ])
            ->add('name', TextType::class, [
                'label' => 'Name',
                'required' => false,
                'help' => 'Optional. Leave blank if no name was given.',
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
        ;

        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $item = $event->getData();
            if (!$item instanceof LostFoundItem || LostFoundItem::STATUS_ARCHIVED === $item->getStatus()) {
                return;
            }

            $item->setStatus($item->showsPickupStatus() ? LostFoundItem::STATUS_PICKUP : LostFoundItem::STATUS_ACTIVE);
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event): void {
            $item = $event->getData();
            if (!$item instanceof LostFoundItem || LostFoundItem::STATUS_ARCHIVED === $item->getStatus()) {
                return;
            }

            $item->setKind(LostFoundItem::STATUS_PICKUP === $item->getStatus() ? 'found' : 'lost');
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LostFoundItem::class,
        ]);
    }
}