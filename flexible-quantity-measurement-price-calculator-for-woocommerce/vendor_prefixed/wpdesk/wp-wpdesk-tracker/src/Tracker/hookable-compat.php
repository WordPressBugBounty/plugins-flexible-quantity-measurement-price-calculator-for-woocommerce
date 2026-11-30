<?php

namespace WDFQVendorFree\WPDesk\Tracker;

if (interface_exists(\WDFQVendorFree\WPDesk\PluginBuilder\Plugin\Hookable::class) && interface_exists(\WDFQVendorFree\WPDesk\PluginBuilder\Plugin\HookableCollection::class)) {
    class_alias(\WDFQVendorFree\WPDesk\PluginBuilder\Plugin\Hookable::class, Hookable::class);
    class_alias(\WDFQVendorFree\WPDesk\PluginBuilder\Plugin\HookableCollection::class, HookableCollection::class);
} else {
    require_once __DIR__ . '/Hookable.php';
    require_once __DIR__ . '/HookableCollection.php';
}
