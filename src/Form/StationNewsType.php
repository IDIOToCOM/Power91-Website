<?php

namespace App\Form;

use App\Entity\StationNews;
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

final class StationNewsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $imageRequired = (bool) $options['image_required'];

        $builder
            ->add('title', TextType::class, ['label' => 'Headline'])
            ->add('slug', TextType::class, [
                'label' => 'URL slug',
                'help' => 'Lowercase with dashes, for example station-remote-boulevard.',
                'required' => false,
            ])
            ->add('teaser', TextareaType::class, [
                'label' => 'Teaser',
                'attr' => ['rows' => 3],
            ])
            ->add('body', TextareaType::class, [
                'label' => 'Full story',
                'attr' => ['rows' => 12],
            ])
            ->add('tagsText', TextType::class, [
                'label' => 'Tags',
                'mapped' => false,
                'required' => false,
                'help' => 'Separate with commas. Example: STUDIO, COMMUNITY, TRENDING',
                'data' => implode(', ', $options['tags_text'] ?? []),
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Cover photo',
                'mapped' => false,
                'required' => $imageRequired,
                'constraints' => [
                    new File(maxSize: '4M'),
                ],
            ])
            ->add('publishedAt', DateTimeType::class, [
                'label' => 'Publish date',
                'widget' => 'single_text',
            ])
            ->add('homepageHideDays', ChoiceType::class, [
                'label' => 'Hide from homepage after',
                'choices' => [
                    'No limit' => StationNews::HOMEPAGE_HIDE_NONE,
                    '7 days' => StationNews::HOMEPAGE_HIDE_WEEK,
                    '30 days' => StationNews::HOMEPAGE_HIDE_MONTH,
                ],
            ])
            ->add('featured', CheckboxType::class, [
                'label' => 'Pin on top of the homepage feed',
                'property_path' => 'featured',
                'required' => false,
            ])
            ->add('published', CheckboxType::class, [
                'label' => 'Published on the public site',
                'property_path' => 'published',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => StationNews::class,
            'image_required' => true,
            'tags_text' => [],
        ]);
        $resolver->setAllowedTypes('tags_text', 'array');
    }
}