<?php
namespace paygw_mesombe\event;

defined('MOODLE_INTERNAL') || die();

class payment_completed extends \core\event\base {
    protected function init() {
        $this->data['crud'] = 'c'; // create
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'payments';
    }

    public static function get_name() {
        return get_string('eventpaymentcompleted', 'paygw_mesombe');
    }

    public function get_description() {
        return "A payment using MeSomb was successfully completed.";
    }
}