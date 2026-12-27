<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Factory;

use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Resource\Factory\TranslatableFactoryInterface;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxInterface;

/**
 * @extends TranslatableFactoryInterface<WhatInBoxInterface>
 */
interface WhatInBoxFactoryInterface extends TranslatableFactoryInterface
{
    public function createNew(): WhatInBoxInterface;

    public function createForProduct(ProductInterface $product): WhatInBoxInterface;
}
