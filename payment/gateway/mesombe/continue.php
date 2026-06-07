<?php

require_once(__DIR__ . '/../../../config.php');  // phpcs:ignore
require_once($CFG->dirroot . '/course/lib.php');

require_login();

$paymentarea = optional_param('paymentarea', null, PARAM_ALPHA);
$itemid = optional_param('itemid', 0, PARAM_INT);
$url = new \moodle_url('/');
if ($courseid = $DB->get_field('enrol', 'courseid', ['enrol' => $paymentarea, 'id' => $itemid])) {
    $url = new \moodle_url('/course/view.php', ['id' => $courseid]);
}
redirect($url);
