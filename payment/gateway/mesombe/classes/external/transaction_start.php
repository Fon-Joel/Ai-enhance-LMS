<?php
declare(strict_types=1);

namespace paygw_mesombe\external;

use context_user;
use context_system;
use core_payment\helper;
use core_external\{external_api, external_function_parameters, external_value, external_single_structure};
use paygw_mesombe\mesombe_helper;

class transaction_start extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'The component name'),
            'paymentarea' => new external_value(PARAM_AREA, 'Payment area in the component'),
            'itemid' => new external_value(PARAM_INT, 'The item id in the context of the component area'),
            'phone' => new external_value(PARAM_INT, 'Phone number of the payer'),
        ]);
    }

    public static function execute(string $component, string $paymentarea, int $itemid, int $phone): array {
        global $DB, $USER;

        self::validate_context(context_user::instance($USER->id));
        self::validate_context(context_system::instance());

        $gateway = 'mesombe';
        $transactionid = '0';

        self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'phone' => $phone,
        ]);

        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, $gateway);
        $helper = new mesombe_helper($config);

        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $user = $helper->current_user_data();
        $userid = (int) $user['id'];

        $amount = $payable->get_amount();
        $currency = $payable->get_currency(); // Should be 'XAF'
        $accountid = $payable->get_account_id();
        $surcharge = helper::get_gateway_surcharge($gateway);
        $cost = helper::get_rounded_cost($amount, $currency, $surcharge);

        $reference = implode('-', [$component, $paymentarea, $itemid, $userid]);

        $response = $helper->request_payment([
            'amount' => $cost,
            'service' => $config['service'], // Or 'ORANGE', 'MOOV' if supporting other providers
            'payer' => $phone,
            'country' => 'CM',
            'currency' => $currency,
            'trxID' => $reference,
        ]);

        if ($response && isset($response['status']) && $response['status'] == 'SUCCESS') {
            $DB->delete_records('paygw_mesombe', ['paymentid' => $itemid, 'userid' => $userid]);
            $transactionid = $response['trxID'] ?? '0';

            $data = (object)[
                'paymentid' => $itemid,
                'userid' => $userid,
                'transactionid' => $transactionid,
                'component' => $component,
                'paymentarea' => $paymentarea,
                'timecreated' => time(),
            ];

            $DB->insert_record('paygw_mesombe', $data);

            $payid = helper::save_payment($accountid,$component,$paymentarea, $itemid,$userid, $amount, $currency,$gateway);

            $message = 'Payment successful.';
        } else {
            $message = $response['message'] ?? 'Payment failed or was not initiated.';
        }

        return [
            'transactionid' => $transactionid,
            'reference' => $reference,
            'message' => $message,
            'paymentid' => $payid,
        ];
    }

    public static function execute_returns() {
        return new external_function_parameters([
            'transactionid' => new external_value(PARAM_RAW, 'A valid transaction id or 0 when not successful'),
            'reference' => new external_value(PARAM_RAW, 'A reference'),          
            'message' => new external_value(PARAM_RAW, 'Message from payment provider'),
            'paymentid' => new external_value(PARAM_RAW, 'Payment id from DB'),
        ]);
    }
}
