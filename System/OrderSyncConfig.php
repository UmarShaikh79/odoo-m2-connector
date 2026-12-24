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

namespace MageTips\Odoo\System;

use MageTips\Odoo\Data\OrderSync\StatusRule;
use MageTips\Odoo\Mapper\OrderSync\StatusRuleMapper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the settings of the order status reports.
 *
 * @since 1.0.0
 */
class OrderSyncConfig
{
    public const XML_PATH_ENABLED = 'magetips_odoo/order_sync/enabled';
    public const XML_PATH_RULES = 'magetips_odoo/order_sync/rules';

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private $scopeConfig;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private $json;

    /** @var \MageTips\Odoo\Mapper\OrderSync\StatusRuleMapper */
    private $ruleMapper;

    /**
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Framework\Serialize\Serializer\Json $json
     * @param \MageTips\Odoo\Mapper\OrderSync\StatusRuleMapper $ruleMapper
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        Json $json,
        StatusRuleMapper $ruleMapper
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->json = $json;
        $this->ruleMapper = $ruleMapper;
    }

    /**
     * Are order changes in Odoo reported?
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Get the rule of a situation. Without a configured row it is reported.
     *
     * @param string $situation
     * @param int $storeId
     * @return StatusRule
     */
    public function getRule(string $situation, int $storeId): StatusRule
    {
        $value = (string)$this->scopeConfig->getValue(self::XML_PATH_RULES, ScopeInterface::SCOPE_STORE, $storeId);
        $rows = $value === '' ? [] : (array)$this->json->unserialize($value);
        foreach ($rows as $row) {
            if (($row['situation'] ?? '') === $situation) {
                return $this->ruleMapper->map((array)$row);
            }
        }

        return $this->ruleMapper->map([]);
    }
}
