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
        $requireCurrentPassword = (bool) $options['require_current_password'];
        $passwordConstraints = $passwordRequired
            ? [new NotBlank(), new Length(min: 12, minMessage: 'Use at least 12 characters.')]
            : [];
        $passwordAttr = ['autocomplete' => 'new-password'];
        if ($passwordRequired) {
            $passwordAttr['minlength'] = 12;
        }

        $builder
            ->add('username', TextType::class, [
                'label' => 'Username',
                'help' => 'This is the name they will type to sign in. Capital letters must match. Example: News.Desk',
                'constraints' => [new NotBlank(), new Length(max: 180)],
                'attr' => ['autocomplete' => 'username'],
            ]);

        if ($requireCurrentPassword) {
            $builder->add('currentPassword', PasswordType::class, [
                'label' => 'Current password',
                'mapped' => false,
                'required' => false,
                'help' => 'Enter the password you use now. This is required when you change your own password.',
                'attr' => ['autocomplete' => 'current-password'],
            ]);
        }

        $builder
            ->add('password', PasswordType::class, [
                'label' => $passwordRequired ? 'Password' : 'New password',
                'mapped' => false,
                'required' => $passwordRequired,
                'help' => $passwordRequired
                    ? 'Use at least 12 characters. A short password of 4 to 11 characters will not be saved.'
                    : 'Leave both password boxes blank to keep the current password. A new password needs at least 12 characters.',
                'constraints' => $passwordConstraints,
                'attr' => $passwordAttr,
            ])
            ->add('confirmPassword', PasswordType::class, [
                'label' => 'Confirm password',
                'mapped' => false,
                'required' => $passwordRequired,
                'help' => 'Type the same password again.',
                'attr' => $passwordAttr,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'password_required' => true,
            'require_current_password' => false,
        ]);
        $resolver->setAllowedTypes('password_required', 'bool');
        $resolver->setAllowedTypes('require_current_password', 'bool');
    }
}
