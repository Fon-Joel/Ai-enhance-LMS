<?php
declare(strict_types=1);

namespace paygw_mesombe\external;

use context_user;
use context_system;
use core_payment\helper;
use core_external\{external_api, external_function_parameters, external_value, external_single_structure};

/**
 * External API to get Mesombe config for JS.
 *
 * @package    paygw_mesombe
 */
class get_config_for_js extends external_api {

    /**
     * Parameters accepted by the API.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Component'),
            'paymentarea' => new external_value(PARAM_AREA, 'Payment area in the component'),
            'itemid' => new external_value(PARAM_INT, 'An identifier for payment area in the component'),
        ]);
    }

    /**
     * Executes the config fetching.
     */
    public static function execute(string $component, string $paymentarea, int $itemid): array {
        global $USER;

        self::validate_context(context_user::instance($USER->id));
        self::validate_context(context_system::instance());

        $gateway = 'mesombe';
        $params = compact('component', 'paymentarea', 'itemid');
        self::validate_parameters(self::execute_parameters(), $params);

        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, $gateway);
        $user = \core_user::get_user($USER->id);
        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $currency = $payable->get_currency();
        $amount = helper::get_rounded_cost($payable->get_amount(), $currency, helper::get_gateway_surcharge($gateway));

        return [
            'applicationkey' => $config['applicationkey'],
            'accesskey' => $config['accesskey'],
            'country' => 'CM',
            'cost' => $amount,
            'currency' => $currency,
            'phone' => $user->phone1 ?? '',  // Ensure 'phone1' exists in user profile fields
            'usercountry' => 'CM',
            'timeout' => 15000,
            'reference' => implode('_', [$component, $paymentarea, $itemid, $user->id]),
        ];
    }

    /**
     * Returns structure.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'applicationkey' => new external_value(PARAM_TEXT, 'Mesombe application key'),
            'accesskey' => new external_value(PARAM_TEXT, 'Mesombe access key'),
            'country' => new external_value(PARAM_TEXT, 'Fixed to CM'),
            'cost' => new external_value(PARAM_FLOAT, 'Final cost to charge'),
            'currency' => new external_value(PARAM_TEXT, 'Currency (FCFA)'),
            'phone' => new external_value(PARAM_TEXT, 'User phone number'),
            'usercountry' => new external_value(PARAM_TEXT, 'User country'),
            'timeout' => new external_value(PARAM_INT, 'Payment timeout'),
            'reference' => new external_value(PARAM_TEXT, 'Unique payment reference'),
        ]);
    }
}
