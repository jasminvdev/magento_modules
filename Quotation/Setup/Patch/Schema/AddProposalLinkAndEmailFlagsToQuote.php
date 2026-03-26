<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Setup\Patch\Schema;

use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;

class AddProposalLinkAndEmailFlagsToQuote implements SchemaPatchInterface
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

        if (!$connection->tableColumnExists($quoteTable, 'proposal_link_token')) {
            $connection->addColumn(
                $quoteTable,
                'proposal_link_token',
                [
                    'type' => Table::TYPE_TEXT,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'Quotation proposal link token',
                ]
            );
        }

        if (!$connection->tableColumnExists($quoteTable, 'proposal_link_used')) {
            $connection->addColumn(
                $quoteTable,
                'proposal_link_used',
                [
                    'type' => Table::TYPE_SMALLINT,
                    'nullable' => false,
                    'default' => 0,
                    'comment' => 'Quotation proposal link used flag',
                ]
            );
        }

        if (!$connection->tableColumnExists($quoteTable, 'proposal_email_sent')) {
            $connection->addColumn(
                $quoteTable,
                'proposal_email_sent',
                [
                    'type' => Table::TYPE_SMALLINT,
                    'nullable' => false,
                    'default' => 0,
                    'comment' => 'Quotation proposal email sent flag',
                ]
            );
        }

        if (!$connection->tableColumnExists($quoteTable, 'rejection_email_sent')) {
            $connection->addColumn(
                $quoteTable,
                'rejection_email_sent',
                [
                    'type' => Table::TYPE_SMALLINT,
                    'nullable' => false,
                    'default' => 0,
                    'comment' => 'Quotation rejection email sent flag',
                ]
            );
        }

        // Optional: allow admins to store locked checkout token on the cloned quote if needed later.
        if (!$connection->tableColumnExists($quoteTable, 'proposal_checkout_token')) {
            $connection->addColumn(
                $quoteTable,
                'proposal_checkout_token',
                [
                    'type' => Table::TYPE_TEXT,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'Token reference for proposal checkout clone quote',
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

