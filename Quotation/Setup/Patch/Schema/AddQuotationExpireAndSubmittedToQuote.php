<?php

declare(strict_types=1);

namespace Invigorate\Quotation\Setup\Patch\Schema;

use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;

class AddQuotationExpireAndSubmittedToQuote implements SchemaPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    public function apply(): void
    {
        $connection = $this->moduleDataSetup->getConnection();

        $this->moduleDataSetup->startSetup();

        $quoteTable = $this->moduleDataSetup->getTable('quote');

        if (!$connection->tableColumnExists($quoteTable, 'quotation_expire')) {
            $connection->addColumn(
                $quoteTable,
                'quotation_expire',
                [
                    'type' => Table::TYPE_DATETIME,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'Quotation Expire',
                ]
            );
        }

        if (!$connection->tableColumnExists($quoteTable, 'is_submited')) {
            $connection->addColumn(
                $quoteTable,
                'is_submited',
                [
                    'type' => Table::TYPE_SMALLINT,
                    'nullable' => false,
                    'default' => 0,
                    'comment' => 'Quotation Submitted Status (0/1/2)',
                ]
            );
        }

        $this->moduleDataSetup->endSetup();
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}

