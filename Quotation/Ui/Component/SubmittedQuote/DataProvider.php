<?php
declare(strict_types=1);

namespace Invigorate\Quotation\Ui\Component\SubmittedQuote;

use Magento\Backend\Model\UrlInterface;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory;
use Magento\Ui\DataProvider\AbstractDataProvider;

class DataProvider extends AbstractDataProvider
{
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        private readonly CollectionFactory $collectionFactory,
        private readonly UrlInterface $backendUrl,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    public function getCollection()
    {
        if ($this->collection !== null) {
            return $this->collection;
        }

        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('is_quotation', 1);
        // Show Submitted (1), Proposal Sent (2) and Rejected (-1)
        $collection->addFieldToFilter('is_submited', ['neq' => 0]);

        $collection->addFieldToSelect([
            'entity_id',
            'customer_email',
            'items_qty',
            'subtotal',
            'quotation_expire',
            'is_submited',
            'updated_at',
        ]);

        $collection->setOrder('updated_at', 'DESC');

        $this->collection = $collection;
        return $collection;
    }

    public function getData(): array
    {
        $data = parent::getData();
        if (!isset($data['items']) || !is_array($data['items'])) {
            return $data;
        }

        foreach ($data['items'] as &$item) {
            $quoteId = (int)($item['entity_id'] ?? 0);
            $status = (int)($item['is_submited'] ?? 0);

            $item['status_label'] = match ($status) {
                2 => __('Proposal Sent')->render(),
                1 => __('Submitted')->render(),
                -1 => __('Rejected')->render(),
                default => '',
            };

            // UI link column uses the column "index" as anchor text. We'll show "Edit"
            // using field "edit", while keeping href in "link".
            if ($quoteId > 0) {
                $item['link'] = $this->backendUrl->getUrl('invigoratequotation/quote/edit', ['quote_id' => $quoteId]);
                $item['edit'] = __('Edit')->render();
            }
        }

        return $data;
    }
}

