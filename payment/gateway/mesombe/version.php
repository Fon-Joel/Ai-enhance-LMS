<?php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'paygw_mesombe';
$plugin->dependencies = ['enrol_fee' => ANY_VERSION];
$plugin->version = 2025051700;
$plugin->supported = [405, 500];
$plugin->requires = 2022041900;
$plugin->maturity = MATURITY_STABLE;
$plugin->release = '1.0';