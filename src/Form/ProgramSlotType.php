<?php

namespace App\Form;

use App\Entity\AirHost;
use App\Entity\ProgramSlot;
use App\Repository\AirHostRepository;
use App\Station\ScheduleSlot;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProgramSlotType extends AbstractType
{
    public function __construct(private readonly AirHostRepository $hosts)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Show'])
            ->add('hosts', EntityType::class, [
                'class' => AirHost::class,
                'choice_label' => 'name',
                'choices' => $this->hosts->findOrdered(),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'by_reference' => false,
                'label' => 'DJs',
                'help' => 'Pick every DJ on this show. Add the DJ on the on-air team first if they are not listed.',
                'attr' => [
                    'class' => 'admin-days',
                    'data-controller' => 'multi-select',
                    'data-multi-select-placeholder-value' => 'Choose DJs',
                    'data-multi-select-search-value' => 'true',
                    'data-multi-select-search-placeholder-value' => 'Search DJs',
                    'data-multi-select-visible-rows-value' => '3',
                ],
            ])
            ->add('hostName', TextType::class, [
                'label' => 'Other host name',
                'required' => false,
                'empty_data' => '',
                'help' => 'Use this when the show has no DJ on the team, such as Power 91 Automation.',
            ])
            ->add('genre', TextType::class, ['label' => 'Genre'])
            ->add('startHour', ChoiceType::class, [
                'label' => 'Starts',
                'choices' => $this->hours(false),
            ])
            ->add('endHour', ChoiceType::class, [
                'label' => 'Ends',
                'choices' => $this->hours(true),
            ])
            ->add('weekdays', ChoiceType::class, [
                'label' => 'Days',
                'choices' => ProgramSlot::WEEKDAYS,
                'multiple' => true,
                'expanded' => true,
                'attr' => [
                    'class' => 'admin-days',
                    'data-controller' => 'multi-select',
                    'data-multi-select-placeholder-value' => 'Choose days',
                    'data-multi-select-search-value' => 'false',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProgramSlot::class,
        ]);
    }

    /**
     * @return array<string, array<string, int>|int>
     */
    private function hours(bool $includeEndOfDay): array
    {
        $am = [];
        $pm = [];

        for ($hour = 0; $hour <= 23; ++$hour) {
            $label = ScheduleSlot::formatHour($hour);
            if ($hour < 12) {
                $am[$label] = $hour;
            } else {
                $pm[$label] = $hour;
            }
        }

        $choices = [
            'AM' => $am,
            'PM' => $pm,
        ];

        if ($includeEndOfDay) {
            $choices['12 AM (end of day)'] = 24;
        }

        return $choices;
    }
}
