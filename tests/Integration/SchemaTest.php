<?php

declare(strict_types=1);

namespace Tests\Vldmrk\SyliusWhatInBoxPlugin\Integration;

use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\ORM\Tools\SchemaValidator;
use Tests\Vldmrk\SyliusWhatInBoxPlugin\WhatInBoxTestCase;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBox;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxImage;
use Vldmrk\SyliusWhatInBoxPlugin\Entity\WhatInBoxTranslation;

final class SchemaTest extends WhatInBoxTestCase
{
    public function testTheMappingIsValid(): void
    {
        $validator = new SchemaValidator($this->entityManager);

        foreach ([WhatInBox::class, WhatInBoxTranslation::class, WhatInBoxImage::class] as $class) {
            self::assertSame([], $validator->validateClass($this->entityManager->getClassMetadata($class)), $class);
        }
    }

    public function testTheTablesAndTheCodeOf128Characters(): void
    {
        $item = $this->entityManager->getClassMetadata(WhatInBox::class);
        self::assertSame('vldmrk_product_what_in_box', $item->getTableName());
        self::assertSame(128, $item->getFieldMapping('code')->length);
        self::assertTrue($item->getFieldMapping('code')->unique);
        self::assertSame('vldmrk_product_what_in_box_translation', $this->entityManager->getClassMetadata(WhatInBoxTranslation::class)->getTableName());
        self::assertSame('vldmrk_product_what_in_box_image', $this->entityManager->getClassMetadata(WhatInBoxImage::class)->getTableName());

        $code = $this->connection()->createSchemaManager()->introspectTable('vldmrk_product_what_in_box')->getColumn('code');
        self::assertSame(128, $code->getLength());
    }

    public function testTheMigrationBuildsTheMappedSchema(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $pending = array_values(array_filter(
            (new SchemaTool($this->entityManager))->getUpdateSchemaSql($metadata),
            static fn (string $sql): bool => str_contains($sql, 'vldmrk_'),
        ));

        self::assertSame([], $pending);
    }
}
