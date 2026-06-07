<?php

define('NO_DEBUG_DISPLAY', true);

require_once(__DIR__ . '/../../../config.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$response = json_decode(file_get_contents('php://input'), true);

if ($response) {
    // Adjust the following key names to match the actual Mesombe callback structure.
    $transactionid = \paygw_mesombe\mesombe_helper::array_helper('transactionId', $response);
    $table = 'paygw_mesombe';
    $gateway = 'mesombe';

    if ($transactionid && $DB->record_exists($table, ['transactionid' => $transactionid])) {
        $payrec = $DB->get_record($table, ['transactionid' => $transactionid]);

        $status = \paygw_mesombe\mesombe_helper::array_helper('status', $response);
        $ramount = \paygw_mesombe\mesombe_helper::array_helper('amount', $response);
        $rcurrency = \paygw_mesombe\mesombe_helper::array_helper('currency', $response);
        $rmessage = \paygw_mesombe\mesombe_helper::array_helper('message', $response);

        // Assume message format is: enrol_fee-fee-13-4
        $exp = explode('-', $rmessage);
        if (count($exp) < 3) {
            http_response_code(400);
            exit;
        }

        $courseid = $DB->get_field('enrol', 'courseid', ['enrol' => $exp[1], 'id' => $payrec->paymentid]);

        $eventargs = [
            'context' => \context_course::instance($courseid),
            'userid' => $payrec->userid,
            'other' => [
                'message' => $rmessage,
                'id' => $transactionid
            ],
        ];

       #  \paygw_mesombe\event\request_log::create($eventargs)->trigger();

        $conf = \core_payment\helper::get_gateway_configuration($exp[0], $exp[1], $payrec->paymentid, $gateway);
        $helper = new \paygw_mesombe\mesombe_helper($conf);
        $payable = helper::get_payable($exp[0], $exp[1], $transactionid);
        $currency = $payable->get_currency();
        $surcharge = helper::get_gateway_surcharge($gateway);
        $amount = helper::get_rounded_cost($payable->get_amount(), $currency, $surcharge);

        if ($status === 'SUCCESSFUL' && $rcurrency === $currency && $ramount == $amount) {
            $helper->enrol_user($transactionid, $payrec->paymentid, $exp[0], $exp[1]);
        }
    }
}
