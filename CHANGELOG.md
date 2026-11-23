1.1.12
=============
* ##### Security Fixes:
    * Added CSRF form key validation in controller
    * Added hidden form key field in email template
    * Cast `order_id` input to integer
    * Cast `email` and `old_email` inputs to string and trimmed
    * Used strict equality (`===`) for email comparison
    * Replaced raw exception message leakage with generic error message and log error
    * Replaced jQuery `.html()` with `.text()` to prevent XSS

1.1.11
=============
* ##### New Features:
    * Add Support for PHP 8.5 and Magento 2.4.9

1.1.10
=============
* ##### New Features:
    * Add support for Magento 2.4.8 / PHP 8.4
    * Update company url to https

1.1.9
=============
* ##### New Features:
    * Add support for PHP 8.3

1.1.8
=============
* ##### New Features:
    * Add Support for Magento 2.4.6 and PHP 8.2

1.1.7
=============
* ##### New Features:
    * Add PHP 8.1 Support
    * Update Index.php

1.1.6
=============
* ##### Refactoring:
    * Code refactoring

1.1.5
=============
* ##### New Features:
    * Update README.md
* ##### Refactoring:
    * Code Refactoring

1.1.4
=============
* ##### New Features:
    * Add support for Magento 2.4.0

1.1.3
=============
* ##### New Features:
    * Add MagePal Core extension

1.1.2
=============
* ##### New Features:
    * Create FUNDING.yml
    * Update README.md
* ##### Fixed bugs:
    * Add Support for PHP 7.3 and Fix issue #1 and #2

1.1.1
=============
* ##### New Features:
    * Merge branch 'master' of github.com:magepal/magento2-edit-order-email
    * Add documentation
    * Update README.md
    * Add translation and add order comment

1.1.0
=============
* ##### New Features:
    * Update composer.json
    * Update README.md
    * Add validation and UI
    * Update customer email address
    * Merge branch 'master' of github.com:magepal/magento2-edit-order-email
    * Add save email functionality
    * Edit Order Email - sample code
* ##### Fixed bugs:
    * Fix typo
