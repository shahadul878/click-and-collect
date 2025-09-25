<?php
/**
 * Asset file for Click & Collect Blocks
 *
 * @package ClickAndCollect
 */

return array(
    'dependencies' => array(
        'wp-blocks',
        'wp-element',
        'wp-i18n',
        'wp-polyfill',
        '@woocommerce/blocks-registry',
        '@woocommerce/settings',
        '@woocommerce/base-context',
    ),
    'version' => CLICK_COLLECT_VERSION,
);
