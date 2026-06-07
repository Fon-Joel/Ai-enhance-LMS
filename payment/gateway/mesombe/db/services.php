<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'paygw_mesombe_get_config_for_js' => [
        'classname' => \paygw_mesombe\external\get_config_for_js::class,
        'methodname' => 'execute',
        'description' => 'Returns the Mesombe configuration settings for JS',
        'type' => 'read',
        'ajax' => true,
    ],
    'paygw_mesombe_transaction_start' => [
        'classname' => \paygw_mesombe\external\transaction_start::class,
        'methodname' => 'execute',
        'description' => 'Starts a new Mesombe payment transaction',
        'type' => 'write',
        'ajax' => true,
    ],
    'paygw_mesombe_transaction_complete' => [
        'classname' => \paygw_mesombe\external\transaction_complete::class,
        'methodname' => 'execute',
        'description' => 'Finalises a Mesombe payment transaction',
        'type' => 'write',
        'ajax' => true,
    ],
];
