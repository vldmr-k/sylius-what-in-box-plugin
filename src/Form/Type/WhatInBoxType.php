<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Form\Type;

use Sylius\Bundle\ResourceBundle\Form\EventSubscriber\AddCodeFormSubscriber;
use Sylius\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Sylius\Bundle\ResourceBundle\Form\Type\ResourceTranslationsType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;

final class WhatInBoxType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->addEventSubscriber(new AddCodeFormSubscriber())
            ->add('enabled', CheckboxType::class, [
                'required' => false,
                'label' => 'sylius.ui.enabled',
            ])
            ->add('quantity', IntegerType::class, [
                'label' => 'sylius.ui.quantity',
                'empty_data' => '1',
            ])
            ->add('position', IntegerType::class, [
                'required' => false,
                'label' => 'sylius.ui.position',
            ])
            ->add('image', WhatInBoxImageType::class, [
                'label' => 'sylius.ui.image',
                'required' => false,
            ])
            ->add('translations', ResourceTranslationsType::class, [
                'entry_type' => WhatInBoxTranslationType::class,
                'label' => 'sylius.ui.translations',
            ])
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'vldmrk_what_in_box';
    }
}
