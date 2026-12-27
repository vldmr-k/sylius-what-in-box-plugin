<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Factory;

use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Sylius\Resource\Factory\TranslatableFactory;
use Sylius\Resource\Translation\Provider\TranslationLocaleProviderInterface;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;
use Webmozart\Assert\Assert;

/**
 * Sylius builds it with the plain factory of the model and the translation locale provider
 * (it implements TranslatableFactoryInterface), so new items get the default locale.
 */
final class WhatInBoxFactory implements WhatInBoxFactoryInterface
{
    private readonly TranslatableFactory $factory;

    /**
     * @param FactoryInterface<WhatInBoxInterface> $factory
     */
    public function __construct(FactoryInterface $factory, TranslationLocaleProviderInterface $localeProvider)
    {
        $this->factory = new TranslatableFactory($factory, $localeProvider);
    }

    public function createNew(): WhatInBoxInterface
    {
        $whatInBox = $this->factory->createNew();
        Assert::isInstanceOf($whatInBox, WhatInBoxInterface::class);

        return $whatInBox;
    }

    public function createForProduct(ProductInterface $product): WhatInBoxInterface
    {
        $whatInBox = $this->createNew();
        $whatInBox->setProduct($product);

        return $whatInBox;
    }
}
