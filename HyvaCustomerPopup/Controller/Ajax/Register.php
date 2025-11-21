<?php
declare(strict_types=1);

namespace InvigorateSystems\HyvaCustomerPopup\Controller\Ajax;

use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Api\Data\AddressInterfaceFactory;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Controller\AbstractAccount;
use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Customer\Model\CustomerExtractor;
use Magento\Customer\Model\Registration;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Url as CustomerUrl;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\State\InputMismatchException;
use Magento\Framework\Exception\StateException;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Customer\Model\Metadata\FormFactory;
use Magento\Customer\Api\Data\RegionInterfaceFactory;
use Psr\Log\LoggerInterface;

/**
 * AJAX controller for customer registration
 */
class Register extends AbstractAccount implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @var Session
     */
    private $customerSession;

    /**
     * @var Registration
     */
    private $registration;

    /**
     * @var Validator
     */
    private $formKeyValidator;

    /**
     * @var DataObjectHelper
     */
    private $dataObjectHelper;

    /**
     * @var AccountManagementInterface
     */
    private $accountManagement;

    /**
     * @var AccountRedirect
     */
    private $accountRedirect;

    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var CookieManagerInterface
     */
    private $cookieManager;

    /**
     * @var CookieMetadataFactory
     */
    private $cookieMetadataFactory;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var CustomerExtractor
     */
    private $customerExtractor;

    /**
     * @var FormFactory
     */
    private $formFactory;

    /**
     * @var RegionInterfaceFactory
     */
    private $regionDataFactory;

    /**
     * @var AddressInterfaceFactory
     */
    private $addressDataFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param Context $context
     * @param Session $customerSession
     * @param Registration $registration
     * @param Validator $formKeyValidator
     * @param DataObjectHelper $dataObjectHelper
     * @param AccountManagementInterface $accountManagement
     * @param AccountRedirect $accountRedirect
     * @param JsonFactory $jsonFactory
     * @param ScopeConfigInterface $scopeConfig
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param StoreManagerInterface $storeManager
     * @param CustomerExtractor $customerExtractor
     * @param FormFactory $formFactory
     * @param RegionInterfaceFactory $regionDataFactory
     * @param AddressInterfaceFactory $addressDataFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Registration $registration,
        Validator $formKeyValidator,
        DataObjectHelper $dataObjectHelper,
        AccountManagementInterface $accountManagement,
        AccountRedirect $accountRedirect,
        JsonFactory $jsonFactory,
        ScopeConfigInterface $scopeConfig,
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        StoreManagerInterface $storeManager,
        CustomerExtractor $customerExtractor,
        FormFactory $formFactory,
        RegionInterfaceFactory $regionDataFactory,
        AddressInterfaceFactory $addressDataFactory,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->registration = $registration;
        $this->formKeyValidator = $formKeyValidator;
        $this->dataObjectHelper = $dataObjectHelper;
        $this->accountManagement = $accountManagement;
        $this->accountRedirect = $accountRedirect;
        $this->jsonFactory = $jsonFactory;
        $this->scopeConfig = $scopeConfig;
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->storeManager = $storeManager;
        $this->customerExtractor = $customerExtractor;
        $this->formFactory = $formFactory;
        $this->regionDataFactory = $regionDataFactory;
        $this->addressDataFactory = $addressDataFactory;
        $this->logger = $logger;
    }

    /**
     * Create CSRF validation exception
     *
     * @param RequestInterface $request
     * @return InvalidRequestException|null
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * Validate for CSRF
     *
     * @param RequestInterface $request
     * @return bool|null
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

    /**
     * Dispatch request
     * Override to prevent redirects for AJAX requests
     *
     * @param RequestInterface $request
     * @return \Magento\Framework\App\ResponseInterface
     */
    public function dispatch(RequestInterface $request)
    {
        // Check if this is an AJAX request before parent dispatch
        $isAjax = $request->isAjax() || 
                  $request->getHeader('X-Requested-With') === 'XMLHttpRequest' ||
                  $request->getParam('isAjax') === 'true';
        
        if ($isAjax && $request->isPost()) {
            // For AJAX requests, skip parent dispatch redirect logic
            // and go directly to execute
            try {
                $this->getRequest()->setDispatched(true);
                $result = $this->execute();
                if ($result instanceof \Magento\Framework\Controller\ResultInterface) {
                    $response = $this->getResponse();
                    $result->renderResult($response);
                    return $response;
                } elseif ($result instanceof \Magento\Framework\App\ResponseInterface) {
                    return $result;
                }
                return $this->getResponse();
            } catch (\Exception $e) {
                $this->logger->error('AJAX registration dispatch error: ' . $e->getMessage(), [
                    'exception' => $e,
                    'trace' => $e->getTraceAsString()
                ]);
                $resultJson = $this->jsonFactory->create();
                $resultJson->setHeader('Content-Type', 'application/json', true);
                $resultJson->setData($this->errorResponse(__('An error occurred. Please try again.')));
                $response = $this->getResponse();
                $resultJson->renderResult($response);
                return $response;
            }
        }
        
        return parent::dispatch($request);
    }

    /**
     * Execute registration
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();
        
        // Ensure we always return JSON, even on errors
        $resultJson->setHeader('Content-Type', 'application/json', true);

        try {
            // Check if request is AJAX - Magento checks for X-Requested-With header
            $request = $this->getRequest();
            $isAjax = $request->isAjax() || 
                      $request->getHeader('X-Requested-With') === 'XMLHttpRequest' ||
                      $request->getParam('isAjax') === 'true';
            
            if (!$isAjax || !$request->isPost()) {
                $this->logger->warning('Registration request not recognized as AJAX', [
                    'isAjax' => $request->isAjax(),
                    'xRequestedWith' => $request->getHeader('X-Requested-With'),
                    'method' => $request->getMethod()
                ]);
                return $resultJson->setData($this->errorResponse(__('Invalid request.')));
            }

            if ($this->customerSession->isLoggedIn()) {
                return $resultJson->setData([
                    'success' => true,
                    'message' => __('You are already registered and signed in.'),
                    'redirectUrl' => $this->resolveRedirectUrl(),
                ]);
            }

            if (!$this->registration->isAllowed()) {
                return $resultJson->setData($this->errorResponse(__('Customer registration is currently disabled.')));
            }

            if (!$this->formKeyValidator->validate($request)) {
                return $resultJson->setData($this->errorResponse(__('Invalid form key. Please refresh the page.')));
            }

            $this->customerSession->regenerateId();

            // Extract customer data using Magento's extractor (handles all fields automatically)
            $customer = $this->customerExtractor->extract('customer_account_create', $request);

            // Extract address if create_address is set
            $address = $this->extractAddress();
            $addresses = $address === null ? [] : [$address];
            $customer->setAddresses($addresses);

            $password = $request->getParam('password');
            $confirmation = $request->getParam('password_confirmation');

            // Validate password confirmation
            if ($password !== $confirmation) {
                return $resultJson->setData($this->errorResponse(__('Please make sure your passwords match.')));
            }

            $redirectUrl = $this->customerSession->getBeforeAuthUrl();

            $customer = $this->accountManagement->createAccount($customer, $password, $redirectUrl);

            $this->_eventManager->dispatch(
                'customer_register_success',
                ['account_controller' => $this, 'customer' => $customer]
            );

            $confirmationStatus = $this->accountManagement->getConfirmationStatus($customer->getId());
            if ($confirmationStatus === AccountManagementInterface::ACCOUNT_CONFIRMATION_REQUIRED) {
                return $resultJson->setData([
                    'success' => true,
                    'message' => __(
                        'We sent a confirmation link to %1. Please confirm your email to activate your account.',
                        $customer->getEmail()
                    )
                ]);
            }

            $this->customerSession->setCustomerDataAsLoggedIn($customer);
            $this->expireSectionCacheCookie();

            return $resultJson->setData([
                'success' => true,
                'message' => __('Welcome! Your account is ready to use.'),
                'redirectUrl' => $this->resolveRedirectUrl(),
            ]);
        } catch (StateException $exception) {
            $this->logger->error('Registration StateException: ' . $exception->getMessage());
            return $resultJson->setData($this->errorResponse(
                __('An account already exists with this email address.')
            ));
        } catch (InputMismatchException | InputException $exception) {
            $this->logger->error('Registration InputException: ' . $exception->getMessage());
            return $resultJson->setData($this->errorResponse($exception->getMessage()));
        } catch (LocalizedException | AuthenticationException $exception) {
            $this->logger->error('Registration LocalizedException: ' . $exception->getMessage());
            return $resultJson->setData($this->errorResponse($exception->getMessage()));
        } catch (\Exception $exception) {
            $this->logger->critical('Registration unexpected exception: ' . $exception->getMessage(), [
                'exception' => $exception,
                'trace' => $exception->getTraceAsString()
            ]);
            return $resultJson->setData($this->errorResponse(
                __('We were unable to create the account. Please try again later.')
            ));
        } catch (\Throwable $exception) {
            $this->logger->critical('Registration fatal error: ' . $exception->getMessage(), [
                'exception' => $exception,
                'trace' => $exception->getTraceAsString()
            ]);
            return $resultJson->setData($this->errorResponse(
                __('An unexpected error occurred. Please try again later.')
            ));
        }
    }

    /**
     * Add address to customer during create account
     *
     * @return AddressInterface|null
     */
    private function extractAddress(): ?AddressInterface
    {
        if (!$this->getRequest()->getParam('create_address')) {
            return null;
        }

        $addressForm = $this->formFactory->create('customer_address', 'customer_register_address');
        $allowedAttributes = $addressForm->getAllowedAttributes();

        $addressData = [];

        $regionDataObject = $this->regionDataFactory->create();
        $userDefinedAttr = $this->getRequest()->getParam('address') ?: [];
        foreach ($allowedAttributes as $attribute) {
            $attributeCode = $attribute->getAttributeCode();
            if ($attribute->isUserDefined()) {
                $value = array_key_exists($attributeCode, $userDefinedAttr)
                    ? $userDefinedAttr[$attributeCode]
                    : null;
            } else {
                $value = $this->getRequest()->getParam($attributeCode);
            }

            if ($value === null) {
                continue;
            }
            switch ($attributeCode) {
                case 'region_id':
                    $regionDataObject->setRegionId($value);
                    break;
                case 'region':
                    $regionDataObject->setRegion($value);
                    break;
                default:
                    $addressData[$attributeCode] = $value;
            }
        }
        $addressData = $addressForm->compactData($addressData);
        unset($addressData['region_id'], $addressData['region']);

        $addressDataObject = $this->addressDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $addressDataObject,
            $addressData,
            AddressInterface::class
        );

        $addressDataObject->setRegion($regionDataObject);
        $addressDataObject->setIsDefaultBilling(
            $this->getRequest()->getParam('default_billing', false)
        );
        $addressDataObject->setIsDefaultShipping(
            $this->getRequest()->getParam('default_shipping', false)
        );

        return $addressDataObject;
    }

    /**
     * Resolve redirect URL
     *
     * @return string
     */
    private function resolveRedirectUrl(): string
    {
        $redirectCookie = $this->accountRedirect->getRedirectCookie();
        $shouldRespectCookie = !(bool) $this->scopeConfig->getValue(
            CustomerUrl::XML_PATH_CUSTOMER_STARTUP_REDIRECT_TO_DASHBOARD,
            ScopeInterface::SCOPE_STORE
        ) && $redirectCookie;

        if ($shouldRespectCookie) {
            $this->accountRedirect->clearRedirectCookie();
            return $this->_redirect->success($redirectCookie);
        }

        $beforeAuthUrl = $this->customerSession->getBeforeAuthUrl(true);
        return $beforeAuthUrl ?: $this->_url->getBaseUrl();
    }

    /**
     * Expire section cache cookie
     *
     * @return void
     */
    private function expireSectionCacheCookie(): void
    {
        if (!$this->cookieManager->getCookie('mage-cache-sessid')) {
            return;
        }

        $metadata = $this->cookieMetadataFactory->createCookieMetadata();
        $metadata->setPath('/');
        $this->cookieManager->deleteCookie('mage-cache-sessid', $metadata);
    }

    /**
     * Create error response
     *
     * @param string|\Magento\Framework\Phrase $message
     * @return array
     */
    private function errorResponse($message): array
    {
        return [
            'success' => false,
            'message' => (string) $message,
        ];
    }
}
