<?php
declare(strict_types=1);

namespace paygw_mesombe\external;

use context_user;
use context_system;
use core_payment\helper;
use core_external\{external_api, external_function_parameters, external_value, external_single_structure};
use paygw_mesombe\mesombe_helper;

/**
 * Completes a payment with the Mesombe payment gateway.
 *
 * @package    paygw_mesombe
 */
class transaction_complete extends external_api {

    /**
     * Defines the parameters accepted.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'The component name'),
            'paymentarea' => new external_value(PARAM_AREA, 'Payment area in the component'),
            'itemid' => new external_value(PARAM_INT, 'The item id in the context of the component area'),
            'reference' => new external_value(PARAM_TEXT, 'Mesombe transaction reference'),
            'paymentid' => new external_value(PARAM_TEXT, 'User payment id'),
        ]);
    }

    /**
     * Complete the transaction.
     */
    public static function execute(string $component, string $paymentarea, int $itemid, string $reference, int $paymentid): array {
        global $USER;

        self::validate_context(context_user::instance($USER->id));
        self::validate_context(context_system::instance());
        self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'reference' => $reference,
            'paymentid' => $paymentid,
        ]);

        // Load configuration and use helper to enroll or confirm.
        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, 'mesombe');
        $helper = new mesombe_helper($config);
        $result = $helper->enrol_user($reference, $paymentid, $component, $paymentarea);

        return [
            'success' => $result !== 'FAILED',
            'message' => $result,
        ];
    }

    /**
     * Defines the structure of the return value.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'True if successful'),
            'message' => new external_value(PARAM_RAW, 'Feedback or error message'),
        ]);
    }
}
