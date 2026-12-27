<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Entity;

use Sylius\Resource\Model\AbstractTranslation;

class WhatInBoxTranslation extends AbstractTranslation implements WhatInBoxTranslationInterface
{
    /** @var int|null */
    protected $id;

    protected ?string $title = null;

    protected ?string $description = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }
}
