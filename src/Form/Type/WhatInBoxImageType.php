<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Form\Type;

use Sylius\Bundle\CoreBundle\Form\Type\ImageType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * The image of an item: only the file (an item has one image, it has no type). Not required: without a file
 * the form gives no image, an item keeps the one it has.
 */
final class WhatInBoxImageType extends ImageType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder->remove('type');
    }

    public function getBlockPrefix(): string
    {
        return 'vldmrk_what_in_box_image';
    }
}
