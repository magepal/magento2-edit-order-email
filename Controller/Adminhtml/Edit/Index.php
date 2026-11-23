<?php
/**
 * Copyright © MagePal LLC. All rights reserved.
 * See COPYING.txt for license details.
 * https://www.magepal.com | support@magepal.com
*/

namespace MagePal\EditOrderEmail\Controller\Adminhtml\Edit;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Escaper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Framework\Validator\EmailAddress;
use Magento\Sales\Api\OrderCustomerManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use MagePal\EditOrderEmail\Helper\Data;
use Psr\Log\LoggerInterface;

class Index extends Action
{

    const ADMIN_RESOURCE = 'MagePal_EditOrderEmail::magepal_editorderemail';
    /**
     * @var OrderRepositoryInterface
     */
    protected $orderRepository;

    /**
     * @var OrderCustomerManagementInterface
     */
    protected $orderCustomerService;

    /**
     * @var CustomerRepositoryInterface $customerRepository
     */
    protected $customerRepository;

    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;
    /**
     * @var EmailAddress
     */
    private $emailAddressValidator;
    /**
     * @var Session
     */
    private $authSession;

    /**
     * @var LoggerInterface
     */
    private $_logger;

    /**
     * @var Escaper
     */
    private  $escaper;

    /**
     * @var Data
     */
    private $helperData;

    /**
     * @var TransportBuilder
     */
    private $transportBuilder;

    /**
     * @var StateInterface
     */
    private $inlineTranslation;

    /**
     * Index constructor.
     * @param Context $context
     * @param OrderRepositoryInterface $orderRepository
     * @param OrderCustomerManagementInterface $orderCustomerService
     * @param JsonFactory $resultJsonFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param EmailAddress $emailAddressValidator
     * @param Session $authSession
     */
    public function __construct(
        Context $context,
        OrderRepositoryInterface $orderRepository,
        OrderCustomerManagementInterface $orderCustomerService,
        JsonFactory $resultJsonFactory,
        CustomerRepositoryInterface $customerRepository,
        EmailAddress $emailAddressValidator,
        Session $authSession,
        LoggerInterface $logger,
        Escaper $escaper,
        Data $helperData,
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation
    ) {
        parent::__construct($context);

        $this->orderRepository = $orderRepository;
        $this->orderCustomerService = $orderCustomerService;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->customerRepository = $customerRepository;
        $this->emailAddressValidator = $emailAddressValidator;
        $this->authSession = $authSession;
        $this->_logger = $logger;
        $this->escaper = $escaper;
        $this->helperData = $helperData;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
    }

    /**
     * Index action
     * @return Json
     * @throws Exception
     */
    public function execute()
    {
        $request = $this->getRequest();

        $orderId = (int)$request->getPost('order_id');
        $emailAddress = trim((string)$request->getPost('email'));
        $oldEmailAddress = trim((string)$request->getPost('old_email'));
        $updateCustomerEmailRecord = (bool) $request->getPost('update_customer_email', false);
        $protectedCode = trim((string)$request->getPost('order_protected_code'));
        $resultJson = $this->resultJsonFactory->create();

        // Check if module is enabled
        if (!$this->helperData->isSetFlag('general/enabled')) {
            return $resultJson->setData(
                [
                    'error' => true,
                    'message' => __('This module is currently disabled. Please enable it in Stores > Configuration > MagePal > Edit Order Email.'),
                    'email' => '',
                    'ajaxExpired' => false
                ]
            );
        }

        if (!$orderId) {
            return $resultJson->setData(
                [
                    'error' => true,
                    'message' => $this->escaper->escapeHtml(__('Invalid order id.')),
                    'email' => '',
                    'ajaxExpired' => false
                ]
            );
        }

        if (!$this->emailAddressValidator->isValid($emailAddress)) {
            return $resultJson->setData(
                [
                    'error' => true,
                    'message' => __('Invalid Email address.'),
                    'email' => '',
                    'ajaxExpired' => false
                ]
            );
        }

        try {
            $order = $this->orderRepository->get($orderId);

            if ($this->helperData->getOrderProtectedCode($order) !== $protectedCode) {
                throw new LocalizedException(__('Something went wrong. Please refresh the page and try again.'));
            }

            if ($order->getEntityId() && $order->getCustomerEmail() === $oldEmailAddress) {
                $comment = sprintf(
                    __("Order email address change from %s to %s by %s"),
                    $order->getCustomerEmail(),
                    $emailAddress,
                    $this->authSession->getUser()->getUserName()
                );

                $order->addStatusHistoryComment($this->escaper->escapeHtml($comment));
                $order->setCustomerEmail($emailAddress);
                $this->orderRepository->save($order);

                foreach ($order->getAddressesCollection() as $address)
                {
                    $address->setEmail($emailAddress)->save();
                }

                // Track if customer email was also updated
                $customerEmailUpdated = false;

                //if update customer email
                if ($updateCustomerEmailRecord
                    && $order->getCustomerId()
                    && $this->isEmailAvailable($emailAddress, $order->getStore()->getWebsiteId())
                ) {
                    $customer = $this->customerRepository->getById($order->getCustomerId());
                    if ($customer->getId()) {
                        $customer->setEmail($emailAddress);
                        $this->customerRepository->save($customer);
                        $customerEmailUpdated = true;
                    }
                }

                // Send notification email to the original email address
                if ($this->helperData->isEmailNotificationEnabled()) {
                    $this->sendEmailChangeNotification(
                        $order,
                        $oldEmailAddress,
                        $emailAddress,
                        $customerEmailUpdated
                    );
                }
            }

            return $resultJson->setData(
                [
                    'error' => false,
                    'message' => __('Email address successfully changed.'),
                    'email' => $emailAddress,
                    'ajaxExpired' => false
                ]
            );
        } catch (Exception $e) {
            $this->_logger->critical($e);
            return $resultJson->setData(
                [
                    'error' => true,
                    'message' => __('An error occurred while changing the email address. Please refresh the page and try again.'),
                    'email' => '',
                    'ajaxExpired' => false
                ]
            );
        }
    }

    public function isEmailAvailable($customerEmail, $websiteId = null)
    {
        try {
            $this->customerRepository->get($customerEmail, $websiteId);
            return false;
        } catch (NoSuchEntityException $e) {
            return true;
        }
    }

    /**
     * Send email change notification to the original email address
     *
     * @param \Magento\Sales\Api\Data\OrderInterface $order
     * @param string $oldEmail
     * @param string $newEmail
     * @param bool $customerEmailUpdated
     * @return void
     */
    protected function sendEmailChangeNotification(
        \Magento\Sales\Api\Data\OrderInterface $order,
        $oldEmail,
        $newEmail,
        $customerEmailUpdated = false
    ) {
        try {
            $this->inlineTranslation->suspend();

            $storeId = $order->getStoreId();
            $templateVars = [
                'order' => $order,
                'order_data' => [
                    'customer_name' => $order->getCustomerName()
                ],
                'old_email' => $oldEmail,
                'new_email' => $newEmail,
                'customer_email_updated' => $customerEmailUpdated ? 'Yes' : '',
                'store' => $order->getStore()
            ];

            $transport = $this->transportBuilder
                ->setTemplateIdentifier($this->helperData->getEmailNotificationTemplate())
                ->setTemplateOptions(
                    [
                        'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                        'store' => $storeId
                    ]
                )
                ->setTemplateVars($templateVars)
                ->setFromByScope($this->helperData->getEmailIdentity(), $storeId)
                ->addTo($oldEmail, $order->getCustomerName())
                ->getTransport();

            $transport->sendMessage();
        } catch (Exception $e) {
            $this->_logger->critical($e);
        } finally {
            $this->inlineTranslation->resume();
        }
    }
}
