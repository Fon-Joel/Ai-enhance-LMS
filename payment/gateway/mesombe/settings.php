<?php

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $str = 'paygw_mtnafrica';
    $settings->add(new admin_setting_heading($str . '_settings', '', get_string('pluginname_desc', $str)));
    \core_payment\helper::add_common_gateway_settings($settings, $str);
}
