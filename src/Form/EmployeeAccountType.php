<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class EmployeeAccountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $passwordRequired = (bool) $options['password_required'];
        $passwordConstraints = [new Length(min: 8, minMessage: 'Use at least 8 characters.')];
        if ($passwordRequired) {
            array_unshift($passwordConstraints, new NotBlank());
        }

        $builder
            ->add('username', TextType::class, [
                'label' => 'Username',
                'constraints' => [new NotBlank(), new Length(max: 180)],
            ])
            ->add('password', PasswordType::class, [
                'label' => $passwordRequired ? 'Password' : 'New password',
                'mapped' => false,
                'required' => $passwordRequired,
                'help' => $passwordRequired ? null : 'Leave blank to keep the current password.',
                'constraints' => $passwordConstraints,
            ])
            ->add('confirmPassword', PasswordType::class, [
                'label' => 'Confirm password',
                'mapped' => false,
                'required' => $passwordRequired,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'password_required' => true,
        ]);
        $resolver->setAllowedTypes('password_required', 'bool');
    }
}
