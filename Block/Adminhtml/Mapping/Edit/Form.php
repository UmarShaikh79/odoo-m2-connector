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

namespace MageTips\Odoo\Block\Adminhtml\Mapping\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Data\Form as DataForm;
use Magento\Framework\Data\Form\Element\Fieldset;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use MageTips\Odoo\Api\Data\MappingInterface;
use MageTips\Odoo\Mapper\Mapping\ScopeMapper;
use MageTips\Odoo\Mapper\Mapping\ValueMapMapper;

/**
 * The fields of the mapping form. The controller passes the field lists in.
 *
 * @since 1.0.0
 */
class Form extends Generic
{
    /** @var \MageTips\Odoo\Mapper\Mapping\ScopeMapper */
    private $scopeMapper;

    /** @var \MageTips\Odoo\Mapper\Mapping\ValueMapMapper */
    private $valueMapMapper;

    /** @var \Magento\Framework\App\Request\DataPersistorInterface */
    private $dataPersistor;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param ScopeMapper $scopeMapper
     * @param ValueMapMapper $valueMapMapper
     * @param DataPersistorInterface $dataPersistor
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        ScopeMapper $scopeMapper,
        ValueMapMapper $valueMapMapper,
        DataPersistorInterface $dataPersistor,
        array $data = []
    ) {
        $this->scopeMapper = $scopeMapper;
        $this->valueMapMapper = $valueMapMapper;
        $this->dataPersistor = $dataPersistor;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareForm()
    {
        $form = $this->_formFactory->create(['data' => [
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save'),
            'method' => 'post',
        ]]);
        $fieldset = $form->addFieldset('mapping', ['legend' => __('Mapping')]);
        $this->addHiddenFields($fieldset);
        $this->addSourceFields($fieldset);
        $this->addRuleFields($fieldset);
        $form->setValues($this->getFormValues());
        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * Add the values that are not shown.
     *
     * @param Fieldset $fieldset
     * @return void
     */
    private function addHiddenFields(Fieldset $fieldset): void
    {
        foreach (['entity_id', 'entity_type', 'scope', 'scope_id'] as $name) {
            $fieldset->addField($name, 'hidden', ['name' => $name]);
        }
    }

    /**
     * Add the Odoo field and where its value comes from.
     *
     * @param Fieldset $fieldset
     * @return void
     */
    private function addSourceFields(Fieldset $fieldset): void
    {
        $fieldset->addField('odoo_field', 'select', [
            'name' => 'odoo_field',
            'label' => __('Odoo field'),
            'required' => true,
            'values' => $this->getOdooOptions(),
        ]);
        $fieldset->addField('source', 'select', [
            'name' => 'source',
            'label' => __('Magento source'),
            'required' => true,
            'values' => $this->getSourceOptions(),
        ]);
        $fieldset->addField('default_value', 'text', [
            'name' => 'default_value',
            'label' => __('Fixed or fallback value'),
            'note' => __('Sent for "Fixed value", and when the Magento field is empty.'),
        ]);
    }

    /**
     * Add how the value is converted and when it is sent.
     *
     * @param Fieldset $fieldset
     * @return void
     */
    private function addRuleFields(Fieldset $fieldset): void
    {
        $fieldset->addField('conversion', 'select', [
            'name' => 'conversion',
            'label' => __('Send as'),
            'values' => $this->getConversionOptions(),
        ]);
        $fieldset->addField('value_map', 'textarea', [
            'name' => 'value_map',
            'label' => __('Value map'),
            'note' => __('One line per value: magento=odoo. Odoo relation fields need the Odoo ID.'),
        ]);
        $yesNo = [1 => __('Yes'), 0 => __('No')];
        $fieldset->addField('is_required', 'select', [
            'name' => 'is_required',
            'label' => __('Required'),
            'options' => $yesNo,
            'note' => __('The order is not exported when a required value is missing.'),
        ]);
        // An exported order is never updated, only customers can be.
        if ($this->getData('entity') === MappingInterface::CUSTOMER) {
            $fieldset->addField('send_on', 'select', [
                'name' => 'send_on',
                'label' => __('Send'),
                'options' => [
                    MappingInterface::SEND_ON_CREATE => __('When the customer is created in Odoo'),
                    MappingInterface::SEND_ON_UPDATE => __('Only to customers already in Odoo'),
                    MappingInterface::SEND_ALWAYS => __('Always'),
                ],
                'note' => __('Writing to existing customers replaces what is in Odoo.'),
            ]);
        }

        $fieldset->addField('is_active', 'select', [
            'name' => 'is_active',
            'label' => __('Active'),
            'options' => $yesNo,
        ]);
    }

    /**
     * Get the typed, saved or default values.
     *
     * A mapping of a wider level is copied without its ID, so that saving creates an override.
     *
     * @return array
     */
    private function getFormValues(): array
    {
        $scope = $this->scopeMapper->map($this->getRequest());
        $values = [
            'entity_type' => $this->getData('entity'),
            'scope' => $scope->getScope(),
            'scope_id' => $scope->getScopeId(),
            'conversion' => MappingInterface::AS_TEXT,
            'send_on' => MappingInterface::SEND_ON_CREATE,
            'is_required' => 0,
            'is_active' => 1,
        ];
        $typed = $this->dataPersistor->get('magetips_odoo_mapping');
        if ($typed) {
            $this->dataPersistor->clear('magetips_odoo_mapping');

            return $typed + $values;
        }

        /** @var MappingInterface|null $mapping */
        $mapping = $this->getData('mapping');
        if (!$mapping) {
            return $values;
        }

        $isOwnLevel = $mapping->getScope() === $scope->getScope() && $mapping->getScopeId() === $scope->getScopeId();
        $saved = [
            'entity_id' => $isOwnLevel ? $mapping->getEntityId() : null,
            'odoo_field' => $mapping->getOdooField(),
            'source' => $mapping->getSourceType() . ':' . $mapping->getMagentoField(),
            'default_value' => $mapping->getDefaultValue(),
            'conversion' => $mapping->getConversion(),
            'value_map' => $this->valueMapMapper->toText($mapping->getValueMap()),
            'is_required' => (int)$mapping->getIsRequired(),
            'send_on' => $mapping->getSendOn(),
            'is_active' => (int)$mapping->getIsActive(),
        ];

        return $saved + $values;
    }

    /**
     * Get the Odoo dropdown.
     *
     * @return array
     */
    private function getOdooOptions(): array
    {
        $options = [['value' => '', 'label' => __('-- Please select --')]];
        foreach ((array)$this->getData('odoo_fields') as $field) {
            $label = sprintf('%s (%s, %s)', $field->getLabel(), $field->getCode(), $field->getType());
            $options[] = ['value' => $field->getCode(), 'label' => $label];
        }

        return $options;
    }

    /**
     * Get the Magento dropdown, grouped by where the value comes from.
     *
     * @return array
     */
    private function getSourceOptions(): array
    {
        $titles = [
            MappingInterface::SOURCE_ORDER_COLUMN => __('Order fields'),
            MappingInterface::SOURCE_ATTRIBUTE => __('Customer attributes'),
            MappingInterface::SOURCE_EXTENSION => __('Extension attributes'),
            MappingInterface::SOURCE_ADDRESS_COLUMN => __('Address fields'),
            MappingInterface::SOURCE_ITEM_COLUMN => __('Order item fields'),
            MappingInterface::SOURCE_PRODUCT => __('Product attributes'),
        ];
        $groups = [];
        foreach ((array)$this->getData('magento_fields') as $field) {
            $label = $field->getLabel() === $field->getCode()
                ? $field->getCode()
                : sprintf('%s (%s)', $field->getLabel(), $field->getCode());
            $value = $field->getSourceType() . ':' . $field->getCode();
            $groups[$field->getSourceType()][] = ['value' => $value, 'label' => $label];
        }

        $options = [
            ['value' => '', 'label' => __('-- Please select --')],
            ['value' => MappingInterface::SOURCE_STATIC . ':', 'label' => __('Fixed value')],
        ];
        foreach ($groups as $type => $fields) {
            $options[] = ['label' => $titles[$type] ?? $type, 'value' => $fields];
        }

        return $options;
    }

    /**
     * Get the conversion dropdown.
     *
     * @return array
     */
    private function getConversionOptions(): array
    {
        return [
            ['value' => MappingInterface::AS_TEXT, 'label' => __('Text')],
            ['value' => MappingInterface::AS_INTEGER, 'label' => __('Whole number or Odoo ID')],
            ['value' => MappingInterface::AS_DECIMAL, 'label' => __('Decimal number')],
            ['value' => MappingInterface::AS_BOOLEAN, 'label' => __('Yes/No')],
            ['value' => MappingInterface::AS_DATE, 'label' => __('Date')],
            ['value' => MappingInterface::AS_DATETIME, 'label' => __('Date and time')],
        ];
    }
}
