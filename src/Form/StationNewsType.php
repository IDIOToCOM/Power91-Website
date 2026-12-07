<?php

namespace App\Form;

use App\Entity\StationNews;
use App\Station\StationCatalog;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

final class StationNewsType extends AbstractType
{
    public function __construct(private readonly SluggerInterface $slugger)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $imageRequired = (bool) $options['image_required'];

        $builder
            ->add('title', TextType::class, ['label' => 'Headline'])
            ->add('slug', TextType::class, [
                'label' => 'URL slug',
                'help' => 'Optional. Leave blank and the site builds one from the headline.',
                'required' => false,
            ])
            ->add('body', TextareaType::class, [
                'label' => 'Full story',
                'attr' => [
                    'rows' => 12,
                    'placeholder' => ' ',
                ],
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
                'label' => 'Published on',
                'widget' => 'single_text',
                'model_timezone' => 'UTC',
                'view_timezone' => StationCatalog::TIMEZONE,
                'help' => 'The date readers see. Pick today or a later day. Checking Published puts the story on the site right away.',
                'attr' => [
                    'min' => (new \DateTimeImmutable('today', new \DateTimeZone(StationCatalog::TIMEZONE)))->format('Y-m-d\T00:00'),
                ],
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
            ->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
                $data = $event->getData();
                if (!\is_array($data)) {
                    return;
                }

                $slug = trim((string) ($data['slug'] ?? ''));
                if ('' === $slug) {
                    $slug = strtolower((string) $this->slugger->slug((string) ($data['title'] ?? '')));
                    $data['slug'] = $slug;
                    $event->setData($data);
                }

                $submitted = (string) ($data['publishedAt'] ?? '');
                $chosenDay = substr($submitted, 0, 10);
                $zone = new \DateTimeZone(StationCatalog::TIMEZONE);
                $today = (new \DateTimeImmutable('today', $zone))->format('Y-m-d');
                if ('' === $chosenDay || $chosenDay >= $today) {
                    return;
                }

                $current = $event->getForm()->getData();
                if ($current instanceof StationNews && null !== $current->getId()) {
                    $existingDay = $current->getPublishedAt()->setTimezone($zone)->format('Y-m-d');
                    if ($chosenDay === $existingDay) {
                        return;
                    }
                }

                $event->getForm()->get('publishedAt')->addError(new FormError('Choose today or a later date.'));
            })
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