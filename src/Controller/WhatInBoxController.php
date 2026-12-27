<?php

declare(strict_types=1);

namespace Vldmrk\SyliusWhatInBoxPlugin\Controller;

use Sylius\Bundle\ResourceBundle\Controller\ResourceController;
use Sylius\Resource\ResourceActions;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vldmrk\SyliusWhatInBoxPlugin\Repository\WhatInBoxRepositoryInterface;

class WhatInBoxController extends ResourceController
{
    public const POSITIONS_CSRF_TOKEN_ID = 'update-what-in-box-position';

    /**
     * Saves the positions sent by the "Save positions" button of the admin grid
     * (the Sylius `save-positions` Stimulus controller): `{whatInBoxes: [{id, position}], _csrf_token}`.
     * Only items of the product in the URL are changed.
     */
    public function updatePositionsAction(Request $request): Response
    {
        $configuration = $this->requestConfigurationFactory->create($this->metadata, $request);
        $this->isGrantedOr403($configuration, ResourceActions::UPDATE);

        /** @var array{whatInBoxes?: list<array{id?: mixed, position?: mixed}>, _csrf_token?: string} $data */
        $data = json_decode($request->getContent(), true) ?? [];

        if ($configuration->isCsrfProtectionEnabled() && !$this->isCsrfTokenValid(self::POSITIONS_CSRF_TOKEN_ID, $data['_csrf_token'] ?? '')) {
            throw new HttpException(Response::HTTP_FORBIDDEN, 'Invalid csrf token.');
        }

        /** @var WhatInBoxRepositoryInterface $repository */
        $repository = $this->repository;
        $productId = $request->attributes->get('productId');

        foreach ($data['whatInBoxes'] ?? [] as $row) {
            $position = $row['position'] ?? null;
            if (!is_numeric($position)) {
                throw new HttpException(Response::HTTP_NOT_ACCEPTABLE, sprintf('The position "%s" is invalid.', is_scalar($position) ? (string) $position : get_debug_type($position)));
            }

            $whatInBox = $repository->findOneByIdAndProductId($row['id'] ?? null, $productId);
            if (null === $whatInBox) {
                throw new HttpException(Response::HTTP_NOT_FOUND, 'The item does not belong to the product.');
            }

            // One flush per item, as Sylius does for variants: the sortable extension moves the others on each.
            $whatInBox->setPosition((int) $position);
            $this->manager->flush();
        }

        return new JsonResponse();
    }
}
