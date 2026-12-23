<?php
/**
 * MageTips_Odoo Module
 *
 * Copyright © 2026 Muhammad Umar. All rights reserved.
 * Licensed under the Open Software License (OSL 3.0).
 *
 * @category  MageTips
 * @package   MageTips_Odoo
 * @author    Muhammad Umar <umarshiekh619@gmail.com>
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License 3.0
 */

declare(strict_types=1);

namespace MageTips\Odoo\Service\Mapping;

use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotSaveException;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Api\MappingRepositoryInterface;
use MageTips\Odoo\Exception\MappingException;
use MageTips\Odoo\Mapper\Mapping\MappingRequestMapper;
use MageTips\Odoo\Validator\MappingValidator;

/**
 * Checks and saves a mapping from the admin form.
 *
 * @since 1.0.0
 */
class StoreMappingService
{
    /** @var \MageTips\Odoo\Mapper\Mapping\MappingRequestMapper */
    private $requestMapper;

    /** @var \MageTips\Odoo\Validator\MappingValidator */
    private $validator;

    /** @var \MageTips\Odoo\Api\MappingRepositoryInterface */
    private $repository;

    /**
     * @param MappingRequestMapper $requestMapper
     * @param MappingValidator $validator
     * @param MappingRepositoryInterface $repository
     */
    public function __construct(
        MappingRequestMapper $requestMapper,
        MappingValidator $validator,
        MappingRepositoryInterface $repository
    ) {
        $this->requestMapper = $requestMapper;
        $this->validator = $validator;
        $this->repository = $repository;
    }

    /**
     * Save the form.
     *
     * @param array $post
     * @return MappingInterface
     * @throws MappingException
     * @throws CouldNotSaveException
     */
    public function execute(array $post): MappingInterface
    {
        $mapping = $this->requestMapper->map($post);
        $this->validator->validate($mapping);
        try {
            return $this->repository->save($mapping);
        } catch (CouldNotSaveException $e) {
            if (!$e->getPrevious() instanceof AlreadyExistsException) {
                throw $e;
            }

            throw new MappingException(__('This Odoo field is already mapped at this level'), $e);
        }
    }
}
