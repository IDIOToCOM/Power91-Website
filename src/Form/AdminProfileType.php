<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class AdminProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, [
                'label' => 'Username',
                'constraints' => [
                    new NotBlank(),
                    new Length(max: 180),
                ],
            ])
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Current password',
                'mapped' => false,
                'constraints' => [new NotBlank(message: 'Enter your current password to save changes.')],
            ])
            ->add('newPassword', PasswordType::class, [
                'label' => 'New password',
                'mapped' => false,
                'required' => false,
                'help' => 'Leave blank to keep the current password.',
                'constraints' => [new Length(min: 8, minMessage: 'Use at least 8 characters.')],
            ])
            ->add('confirmPassword', PasswordType::class, [
                'label' => 'Confirm new password',
                'mapped' => false,
                'required' => false,
            ]);
    }
}
