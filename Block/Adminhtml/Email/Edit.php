<?php
/**
 * Copyright © MagePal LLC. All rights reserved.
 * See COPYING.txt for license details.
 * https://www.magepal.com | support@magepal.com
 */

namespace MagePal\EditOrderEmail\Block\Adminhtml\Email;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;
use Magento\Sales\Api\Data\OrderInterface;
use MagePal\EditOrderEmail\Helper\Data;

/**
 * Class Edit
 * @package MagePal\EditOrderEmail\Block\Adminhtml\Email
 */
class Edit extends Template
{
    /**
     * Core registry
     *
     * @var Registry
     */
    protected $coreRegistry = null;

    /**
     * MagePal Helper
     *
     * @var Data
     */
    protected $_helper;

    /**
     * Edit constructor.
     * @param Context $context
     * @param Registry $coreRegistry
     * @param Data $helper
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        Data $helper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->coreRegistry = $coreRegistry;
        $this->_helper = $helper;
    }

    /**
     * @return string
     */
    public function getAdminPostUrl()
    {
        return $this->getUrl('editorderemail/edit/index');
    }

    /**
     * @return int
     */
    public function getOrderId()
    {
        return $this->getRequest()->getParam('order_id');
    }

    public function getOrder()
    {
        return $this->coreRegistry->registry('sales_order');
    }

    /**
     * @return int
     */
    public function getAutocheckEmail()
    {
        return $this->_helper->isSetFlag('general/update_customer_email') ? 1 : 0;
    }

    /**
     * @return string
     */
    public function getEmailAddress()
    {
        /** @var OrderInterface $order */
        if ($order = $this->getOrder()) {
            return $order->getCustomerEmail();
        }

        return '';
    }

    /**
     * @return bool
     */
    public function hasCustomerId()
    {
        /** @var OrderInterface $order */
        return ($order = $this->getOrder()) && (bool)$order->getCustomerId();

    }

    /**
     * @return string
     */
    public function getOrderProtectedCode() {
        return $this->_helper->getOrderProtectedCode($this->getOrder());
    }

    /**
     * @return string
     */
    protected function _toHtml()
    {
        if (!$this->_authorization->isAllowed('MagePal_EditOrderEmail::magepal_editorderemail')) {
            return '';
        }

        if (!$this->_helper->isSetFlag('general/enabled')) {
            return '';
        }

        return parent::_toHtml();
    }
}
