<?php

namespace WDFQVendorFree\WPDesk\Library\PluginUpdateReminder\Plugin;

use WDFQVendorFree\WPDesk\PluginBuilder\Plugin\Hookable as BuilderHookable;
if (interface_exists(BuilderHookable::class)) {
    class_alias(BuilderHookable::class, __NAMESPACE__ . '\Hookable');
} else {
    interface Hookable
    {
        public function hooks();
    }
}
