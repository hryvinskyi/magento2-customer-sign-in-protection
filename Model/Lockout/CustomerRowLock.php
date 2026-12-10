<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Magento\Customer\Model\CustomerRegistry;
use Magento\Framework\App\ResourceConnection;

/**
 * Locks the customer's row for the length of a transaction, and drops the customer's cached copy once it holds it
 */
class CustomerRowLock implements CustomerRowLockInterface
{
    /**
     * @param ResourceConnection $resources
     * @param CustomerRegistry $registry
     */
    public function __construct(
        private readonly ResourceConnection $resources,
        private readonly CustomerRegistry $registry
    ) {
    }

    /**
     * @inheritDoc
     */
    public function run(int $customerId, callable $work): mixed
    {
        $connection = $this->resources->getConnection();
        $connection->beginTransaction();
        try {
            $connection->fetchOne(
                $connection->select()
                    ->from($this->resources->getTableName('customer_entity'), ['entity_id'])
                    ->where('entity_id = ?', $customerId)
                    ->forUpdate(true)
            );
            $this->registry->remove($customerId);
            $result = $work();
            $connection->commit();
        } catch (\Throwable $failure) {
            $connection->rollBack();
            throw $failure;
        }

        return $result;
    }
}
