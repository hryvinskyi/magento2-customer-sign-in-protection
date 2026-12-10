<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config\Backend;

use Hryvinskyi\CustomerSignInProtection\Model\Config\EmailList;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Validator\EmailAddress;

/**
 * Saves a list of e-mail addresses only when every entry is one, written as "a@example.com, b@example.com"
 */
class EmailListValue extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param EmailList $emailList
     * @param EmailAddress $validator
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly EmailList $emailList,
        private readonly EmailAddress $validator,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Refuse a list with an entry that is not an e-mail address, and write the list the one way
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $addresses = $this->emailList->parse((string)$this->getValue());
        $invalid = array_values(array_filter(
            $addresses,
            fn (string $address): bool => !$this->validator->isValid($address)
        ));
        if ($invalid !== []) {
            throw new ValidatorException(__('These are not email addresses: %1', implode(', ', $invalid)));
        }
        $this->setValue(implode(', ', $addresses));

        return parent::beforeSave();
    }
}
