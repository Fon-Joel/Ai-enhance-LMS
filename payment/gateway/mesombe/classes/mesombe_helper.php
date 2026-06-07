<?php
declare(strict_types=1);

namespace paygw_mesombe;

require_once(__DIR__ . '/../vendor/autoload.php');


defined('MOODLE_INTERNAL') || die();

use core_payment\helper;
use MeSomb\Operation\PaymentOperation;


class mesombe_helper {

    private string $applicationKey;
    private string $accessKey;
    private string $secretKey;

    public function __construct(array $config) {
        $this->applicationKey = $config['application'] ?? '';
        $this->accessKey = $config['access'] ?? '';
        $this->secretKey = $config['secret'] ?? '';
    }

    /**
     * Makes a payment request to the Mesombe API.
     *
     * @param array $params
     * @return array
     */
    // public function request_payment(array $params): array {
    //     if (empty($this->applicationKey) || empty($this->accessKey) || empty($this->secretKey)) {
    //         return [
    //             'status' => 'ERROR',
    //             'message' => 'Missing Mesombe API credentials',
    //         ];
    //     }

    //     $url = 'https://mesomb.hachther.com/api/v1.1/collect/';

    //     $payload = [
    //         'amount'   => $params['amount'],
    //         'payer'    => $params['payer'],
    //         'service'  => $params['service'],
    //         'country'  => $params['country'],
    //         'trxID'    => $params['trxID'],
    //         'currency' => $params['currency'],
    //     ];

    //     $headers = [
    //         'X-MeSomb-Application: ' . $this->applicationKey,
    //         'X-MeSomb-AccessKey: ' . $this->accessKey,
    //         'X-MeSomb-SecretKey: ' . $this->secretKey,
    //         'Content-Type: application/json',
    //     ];

    //     $ch = curl_init($url);
    //     curl_setopt_array($ch, [
    //         CURLOPT_RETURNTRANSFER => true,
    //         CURLOPT_HTTPHEADER => $headers,
    //         CURLOPT_POSTFIELDS => json_encode($payload),
    //         CURLOPT_POST => true,
    //     ]);

    //     $response = curl_exec($ch);
    //     $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    //     curl_close($ch);

    //     if ($httpcode === 200 || $httpcode === 201) {
    //         $result = json_decode($response, true);
    //         return [
    //             'status' => 'SUCCESS',
    //             'trxID' => $result['trx'] ?? null,
    //             'message' => $result['message'] ?? 'Payment completed',
    //         ];
    //     }

    //     return [
    //         'status' => 'ERROR',
    //         'message' => 'Request failed with HTTP ' . $httpcode,
    //     ];
    // }

    public function request_payment(array $params): array {
        if (empty($this->applicationKey) || empty($this->accessKey) || empty($this->secretKey)) {
            return [
                'status' => 'ERROR',
                'message' => 'Missing Mesombe API credentials',
            ];
        }
        try {
            $client = new PaymentOperation($this->applicationKey, $this->accessKey, $this->secretKey);

            $response = $client->makeCollect([
                'payer' => $params['payer'],
                'amount' => $params['amount'],
                'service' => $params['service'],
                'country' => 'CM',
                'currency' => 'XAF',               
                'location' => [
                    'town' => 'Douala',
                    'region' => 'Littoral',
                    'country' => 'CM',
                ]
            ]);

            if ($response->isTransactionSuccess()) {
                return [
                    'status' => 'SUCCESS',
                    'trxID' => $response->reference ?? '0',
                    'message' => $response->message,
                ];
            } else {
                return [
                    'status' => 'ERROR',
                    'message' => $response->message ?? 'Transaction failed',
                ];
            }

        } catch (\Exception $e) {
            return [
                'status' => 'ERROR',
                'message' => $e->getMessage(),
            ];
        }
    }
    /**
     * Enrol a user after successful payment.
     *
     * @param string $transactionid
     * @param int $paymentid
     * @param string $component
     * @param string $paymentarea
     * @return void
     */
    public function enrol_user(string $transactionid, int $paymentid, string $component, string $paymentarea): string {
        global $DB, $USER;

        // Get the Mesombe record by payment ID
        $record = $DB->get_record('paygw_mesombe', ['transactionid' => $transactionid], '*', IGNORE_MISSING);
        if (!$record) {
            return 'FAILED: Mesombe record not found';
        }

        // Update the Mesombe record with the transaction ID
        $record->transactionid = $transactionid;
        $DB->update_record('paygw_mesombe', $record);

        // Get the payment record to fetch itemid
        $payment = $DB->get_record('payments', ['id' => $paymentid], '*', IGNORE_MISSING);
        if (!$payment) {
            return 'FAILED: Payment record not found';
        }

        $itemid = (int)$payment->itemid;
        $userid = (int)$USER->id;

        // Deliver the order
        helper::deliver_order($component, $paymentarea, $itemid, $paymentid, $userid);

        return 'SUCCESSFUL';
    }


    /**
     * Get current Moodle user data.
     *
     * @return array
     */
    public function current_user_data(): array {
        global $USER;

        return [
            'id' => (int) $USER->id,
            'email' => $USER->email,
            'firstname' => $USER->firstname,
            'lastname' => $USER->lastname,
            'phone' => $USER->phone1 ?? '',
            'country' => 'CM',
        ];
    }

    /**
     * Extracts value safely from array.
     *
     * @param string $key
     * @param array $array
     * @return mixed|null
     */
    public static function array_helper(string $key, array $array) {
        return $array[$key] ?? null;
    }

    /**
     * Returns surcharge for this gateway.
     *
     * @param string $gateway
     * @return float
     */
    public static function get_gateway_surcharge(string $gateway): float {
        $surcharge = get_config('paygw_' . $gateway, 'surcharge');
        return $surcharge ? (float)$surcharge : 0.0;
    }

    /**
     * Returns rounded amount including surcharge.
     *
     * @param float $amount
     * @param string $currency
     * @param float $surcharge
     * @return float
     */
    public static function get_rounded_cost(float $amount, string $currency, float $surcharge): float {
        $total = $amount + ($amount * $surcharge / 100);
        return round($total, 2);
    }

    /**
     * Retrieves the payable object using payment identifiers.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @return \core_payment\local\entity\payable
     */
    public static function get_payable(string $component, string $paymentarea, int $itemid): \core_payment\local\entity\payable {
        return \core_payment\helper::get_payable($component, $paymentarea, $itemid);
    }
}
