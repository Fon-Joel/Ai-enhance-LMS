<?php
// Moodle CLI script to predict using enabled models.
define('CLI_SCRIPT', true);
require(__DIR__.'/../../../../config.php');
require_once($CFG->dirroot.'/admin/tool/analytics/cli/predictlib.php');

tool_analytics_predict_cli();
