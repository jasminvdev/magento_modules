<?php

namespace InvigorateSystems\RabbitTest\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Json\Helper\Data as JsonHelper;
use Magento\Framework\MessageQueue\PublisherInterface;
use Psr\Log\LoggerInterface as Logger;

class InRabbitMQ extends Action
{
    private $resultJsonFactory;
    private $jsonHelper;
    private $publisher;
    private $logger;

    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        JsonHelper $jsonHelper,
        PublisherInterface $publisher,
        Logger $logger
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->jsonHelper = $jsonHelper;
        $this->publisher = $publisher;
        $this->logger = $logger;
    }

    public function execute()
    {
        // pr();
        $resultJson = $this->resultJsonFactory->create();

        try {
            // Dummy product data
            $productId = rand(100, 999);
            $item = ['sku' => 'TEST-' . $productId, 'name' => 'RabbitMQ Test Product'];

            $publishData = ['mage_pro_id' => $productId, 'item' => $item];

            // Topic name should match your queue_publisher.xml topic
            $this->publisher->publish('yourtopibname.topic', $this->jsonHelper->jsonEncode($publishData));

            return $resultJson->setData(['msg' => 'success']);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
            return $resultJson->setData(['error' => $e->getMessage()]);
        }
    }
}
