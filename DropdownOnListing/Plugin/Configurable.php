<?php
declare(strict_types=1);
namespace InvigorateSystems\DropdownOnListing\Plugin;

class Configurable
{
    /**
     * @var \Magento\Framework\Json\EncoderInterface
     */
    protected $jsonEncoder;

    /**
     * @var \Magento\Framework\Json\DecoderInterface
     */
    protected $jsonDecoder;

    /**
     * @var \InvigorateSystems\DropdownOnListing\Helper\Data
     */
    protected $helper;

    /**
     * Constructor
     *
     * @param \Magento\Framework\Json\EncoderInterface $jsonEncoder
     * @param \Magento\Framework\Json\DecoderInterface $jsonDecoder
     * @param \InvigorateSystems\DropdownOnListing\Helper\Data $helper
     */
    public function __construct(
        \Magento\Framework\Json\EncoderInterface $jsonEncoder,
        \Magento\Framework\Json\DecoderInterface $jsonDecoder,
        \InvigorateSystems\DropdownOnListing\Helper\Data $helper
    ) {
        $this->jsonEncoder = $jsonEncoder;
        $this->jsonDecoder = $jsonDecoder;
        $this->helper = $helper;
    }

    /**
     * @inheritdoc
     */
    public function afterGetJsonConfig(
        \Magento\ConfigurableProduct\Block\Product\View\Type\Configurable $subject,
        $result
    ) {
        $result = $this->jsonDecoder->decode($result);
        $result = array_merge($result, ['isPreselectOnPdpEnabled'=> $this->helper->isPreselectOnPdpEnabled()]);
        $result = array_merge($result, ['isDropdownEnabled'=> $this->helper->isEnabled()]);
        return $this->jsonEncoder->encode($result);
    }
}
