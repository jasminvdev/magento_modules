<?php
namespace InvigorateSystems\ProductDisableToRedirect\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\UrlInterface;
use Magento\Framework\App\ActionInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;

class RedirectSearchPage implements ObserverInterface
{
    protected $redirect;
    protected $actionFlag;
    protected $productRepository;
    protected $url;

    public function __construct(
        RedirectInterface $redirect,
        ActionFlag $actionFlag,
        UrlInterface $url,
        ProductRepositoryInterface $productRepository
    ) {
        $this->redirect = $redirect;
        $this->actionFlag = $actionFlag;
        $this->url = $url;
        $this->productRepository = $productRepository;
    }

    public function execute(Observer $observer)
    {
        $controller = $observer->getEvent()->getControllerAction();
        $request = $controller->getRequest();
        $productId = $request->getParam("id");
        $product = $this->productRepository->getById($productId);

        if ($product && $product->getStatus() == \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_DISABLED) {
            $baseUrl = $this->url->getUrl('catalogsearch/result');
            $searchUrl = $baseUrl . '?q=' . urlencode($product->getName());
            $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
            $this->redirect->redirect(
                $observer->getEvent()->getControllerAction()->getResponse(),
                $searchUrl
            );
        }
    }
}
