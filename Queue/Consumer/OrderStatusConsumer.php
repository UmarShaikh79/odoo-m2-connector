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

namespace MageTips\Odoo\Queue\Consumer;

use MageTips\Odoo\Exception\OrderSyncException;
use MageTips\Odoo\Service\Import\OrderSync\ApplyChangeService;
use MageTips\Odoo\Validator\StatusChangeMessageValidator;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

/**
 * Takes order updates from the queue.
 *
 * @since 1.0.0
 */
class OrderStatusConsumer
{
    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \MageTips\Odoo\Validator\StatusChangeMessageValidator */
    private $validator;

    /** @var \MageTips\Odoo\Service\Import\OrderSync\ApplyChangeService */
    private $applyChange;

    /** @var \Psr\Log\LoggerInterface */
    private $logger;

    /**
     * @param \Magento\Framework\Serialize\Serializer\Json $json
     * @param \MageTips\Odoo\Validator\StatusChangeMessageValidator $validator
     * @param \MageTips\Odoo\Service\Import\OrderSync\ApplyChangeService $applyChange
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(
        Json $json,
        StatusChangeMessageValidator $validator,
        ApplyChangeService $applyChange,
        LoggerInterface $logger
    ) {
        $this->json = $json;
        $this->validator = $validator;
        $this->applyChange = $applyChange;
        $this->logger = $logger;
    }

    /**
     * Handle one message.
     *
     * @param string $message
     * @return void
     */
    public function process(string $message): void
    {
        $data = (array)$this->json->unserialize($message);
        try {
            $this->validator->validate($data);
        } catch (OrderSyncException $e) {
            $this->logger->error('invalid order status message: ' . $e->getLogMessage());
            return;
        }

        $this->applyChange->execute((int)$data['id']);
    }
}
