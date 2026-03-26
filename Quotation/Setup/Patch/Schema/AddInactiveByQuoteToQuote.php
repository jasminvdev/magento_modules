<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Setup\Patch\Schema;

use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;

class AddInactiveByQuoteToQuote implements SchemaPatchInterface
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
        if (!$connection->tableColumnExists($quoteTable, 'in_active_by_quote')) {
            $connection->addColumn(
                $quoteTable,
                'in_active_by_quote',
                [
                    'type' => Table::TYPE_INTEGER,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'Related quote id used to inactivate this quote in flow',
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

