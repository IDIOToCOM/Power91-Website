<?php

namespace App\Validator;

use App\Entity\ProgramSlot;
use App\Repository\ProgramSlotRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class NoScheduleOverlapValidator extends ConstraintValidator
{
    public function __construct(private readonly ProgramSlotRepository $slots)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof NoScheduleOverlap) {
            throw new UnexpectedTypeException($constraint, NoScheduleOverlap::class);
        }

        if (null === $value) {
            return;
        }

        if (!$value instanceof ProgramSlot) {
            throw new UnexpectedValueException($value, ProgramSlot::class);
        }

        if ($value->getStartHour() === $value->getEndHour() || [] === $value->getWeekdays()) {
            return;
        }

        foreach ($this->slots->findOrdered() as $existing) {
            if (null !== $value->getId() && $existing->getId() === $value->getId()) {
                continue;
            }

            if (!$value->overlaps($existing)) {
                continue;
            }

            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ show }}', $existing->getTitle())
                ->setParameter('{{ days }}', ProgramSlot::weekdayNames($value->sharedWeekdays($existing)))
                ->setParameter('{{ window }}', $existing->windowLabel())
                ->atPath('startHour')
                ->addViolation();

            return;
        }
    }
}
