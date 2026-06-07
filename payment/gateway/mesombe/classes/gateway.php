<?php
namespace paygw_mesombe;

/**
 * The gateway class for Mesombe payment gateway.
 *
 * @copyright  
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gateway extends \core_payment\gateway {

    /**
     * Mesombe is mainly used in XAF (CFA Franc).
     *
     * @return array
     */
    public static function get_supported_currencies(): array {
        return ['XAF']; // Extend if Mesombe supports more
    }

    /**
     * Configuration form for the gateway instance
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('text', 'secret', get_string('secretkey', 'paygw_mesombe'));
        $mform->setType('secret', PARAM_TEXT);
        $mform->addHelpButton('secret', 'secret', 'paygw_mesombe');

        $mform->addElement('text', 'application', get_string('applicationkey', 'paygw_mesombe'));
        $mform->setType('application', PARAM_TEXT);
        $mform->addHelpButton('application', 'application', 'paygw_mesombe');

        $mform->addElement('text', 'access', get_string('accesskey', 'paygw_mesombe'));
        $mform->setType('access', PARAM_TEXT);
        $mform->addHelpButton('access', 'access', 'paygw_mesombe');

        $options = [
            'MTN' => get_string('mtn', 'paygw_mesombe'),
            'ORANGE' => get_string('orange', 'paygw_mesombe'),
        ];
        $mform->addElement('select', 'service', get_string('service', 'paygw_mesombe'), $options);
        $mform->addHelpButton('service', 'service', 'paygw_mesombe');

        $envoptions = [
            'live' => get_string('live', 'paygw_mesombe'),
            'sandbox' => get_string('sandbox', 'paygw_mesombe'),
        ];
        $mform->addElement('select', 'environment', get_string('environment', 'paygw_mesombe'), $envoptions);
        $mform->addHelpButton('environment', 'environment', 'paygw_mesombe');
    }


    /**
     * Validates the Mesombe configuration form.
     *
     * @param \core_payment\form\account_gateway $form
     * @param \stdClass $data
     * @param array $files
     * @param array $errors
     */
    public static function validate_gateway_form(\core_payment\form\account_gateway $form,
                                                \stdClass $data, array $files, array &$errors): void {
        if ($data->enabled) {
            if ( empty($data->secret) || empty($data->application)
                || empty($data->access) || empty($data->service)) {
                $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
            }
        }
    }

}
