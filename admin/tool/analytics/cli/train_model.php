<?php
// Moodle CLI script to train predictive models.
define('CLI_SCRIPT', true);
require(__DIR__.'/../../../../config.php');
require_once($CFG->dirroot.'/admin/tool/analytics/cli/trainlib.php');

tool_analytics_train_cli();
