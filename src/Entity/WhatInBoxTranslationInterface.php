<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Entity;

use Sylius\Resource\Model\ResourceInterface;
use Sylius\Resource\Model\TranslationInterface;

interface WhatInBoxTranslationInterface extends ResourceInterface, TranslationInterface
{
    public function getTitle(): ?string;

    public function setTitle(?string $title): void;

    public function getDescription(): ?string;

    public function setDescription(?string $description): void;
}
