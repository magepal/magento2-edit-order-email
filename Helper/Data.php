<?php
/**
 * Copyright © MagePal LLC. All rights reserved.
 * See COPYING.txt for license details.
 * https://www.magepal.com | support@magepal.com
 */
namespace MagePal\EditOrderEmail\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;

class Data extends AbstractHelper
{
    /**
     * Retrieve the config value.
     *
     * @param string $configPath
     * @return bool
     */
    public function isSetFlag($configPath)
    {
        return $this->scopeConfig->isSetFlag(
            'magepal_editorderemail/' . $configPath,
            ScopeInterface::SCOPE_STORE
        );
    }


    /**
     * @param $order
     * @return string
     */
    public function getOrderProtectedCode($order)
    {
        return md5($order->getId() . $order->getCreatedAt() . $order->getProtectedCode());
    }

    /**
     * Check if email notification is enabled
     *
     * @return bool
     */
    public function isEmailNotificationEnabled()
    {
        return $this->isSetFlag('email_notification/enabled');
    }

    /**
     * Get the email template ID for order email change notification
     *
     * @return string
     */
    public function getEmailNotificationTemplate()
    {
        return $this->scopeConfig->getValue(
            'magepal_editorderemail/email_notification/email_template',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get the email identity for order email change notification
     *
     * @return string
     */
    public function getEmailIdentity()
    {
        return $this->scopeConfig->getValue(
            'magepal_editorderemail/email_notification/email_identity',
            ScopeInterface::SCOPE_STORE
        );
    }
}
