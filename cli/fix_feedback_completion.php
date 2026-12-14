<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * CLI script to fix feedback completion for users reset before feedback support was added.
 *
 * Finds users that have a feedback response but whose activity completion record was removed
 * (or is incomplete) by a recompletion reset, archives their responses and deletes them so the
 * "Submit feedback" completion rule is reset and the feedback can be submitted again.
 *
 * @package     local_recompletion
 * @copyright   2026 Enovation
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/completionlib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'courseid' => '', 'execute' => false],
    ['h' => 'help']
);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL . '  ', $unrecognised)));
}

if ($options['help'] || $options['courseid'] === '') {
    echo "Reset feedback responses of users whose feedback completion was left inconsistent by a recompletion reset.

A user is affected when the feedback has the 'Submit feedback' completion rule, the user has a response, and
the user's activity completion record is missing or incomplete. Their responses are archived to
local_recompletion_fbc/local_recompletion_fbv and then deleted.

By default this is a dry run and nothing is changed.

Options:
-h, --help          Print out this help
--courseid=LIST     Comma separated list of course ids, or 'all' for every course with recompletion enabled
--execute           Archive and delete the responses (without this a dry run is performed)

Example:
\$ sudo -u www-data /usr/bin/php local/recompletion/cli/fix_feedback_completion.php --courseid=12,15
\$ sudo -u www-data /usr/bin/php local/recompletion/cli/fix_feedback_completion.php --courseid=12,15 --execute
";
    exit(0);
}

if ($options['courseid'] === 'all') {
    $courseids = $DB->get_fieldset_select(
        'local_recompletion_config',
        'DISTINCT course',
        "name = 'recompletiontype' AND value <> ''"
    );
} else {
    $courseids = array_filter(array_map('intval', explode(',', $options['courseid'])));
}
if (empty($courseids)) {
    cli_error('No courses found.');
}

$execute = !empty($options['execute']);
cli_heading($execute ? 'Fixing feedback completion' : 'Fixing feedback completion (dry run, use --execute to apply)');

$total = 0;
foreach ($courseids as $courseid) {
    $course = $DB->get_record('course', ['id' => $courseid]);
    if (!$course) {
        mtrace("Course $courseid not found, skipping");
        continue;
    }
    $recompletion = $DB->get_field('local_recompletion_config', 'value', ['course' => $courseid, 'name' => 'recompletiontype']);
    if (empty($recompletion)) {
        mtrace("Course $courseid: recompletion is not enabled, skipping");
        continue;
    }

    // Feedback activities that use the "Submit feedback" completion rule.
    $sql = "SELECT cm.id AS cmid, f.id AS feedbackid, f.name
              FROM {course_modules} cm
              JOIN {modules} m ON m.id = cm.module AND m.name = 'feedback'
              JOIN {feedback} f ON f.id = cm.instance
             WHERE cm.course = :course AND cm.deletioninprogress = 0 AND cm.completion > 0 AND f.completionsubmit = 1";
    $feedbacks = $DB->get_records_sql($sql, ['course' => $courseid]);

    foreach ($feedbacks as $fb) {
        // Users with a response but a missing or incomplete activity completion record.
        $sql = "SELECT DISTINCT fc.userid
                  FROM {feedback_completed} fc
                  JOIN {user} u ON u.id = fc.userid AND u.deleted = 0
             LEFT JOIN {course_modules_completion} cmc ON cmc.coursemoduleid = :cmid AND cmc.userid = fc.userid
                 WHERE fc.feedback = :feedbackid AND fc.userid > 0
                       AND (cmc.id IS NULL OR cmc.completionstate = :incomplete)";
        $userids = $DB->get_fieldset_sql($sql, [
            'cmid' => $fb->cmid,
            'feedbackid' => $fb->feedbackid,
            'incomplete' => COMPLETION_INCOMPLETE,
        ]);

        mtrace("Course $courseid, feedback '{$fb->name}' (cmid {$fb->cmid}): " . count($userids) . ' affected user(s)');
        foreach ($userids as $userid) {
            if ($execute) {
                $removed = \local_recompletion\plugins\mod_feedback::delete_user_responses(
                    $userid,
                    $courseid,
                    true,
                    [$fb->feedbackid]
                );
                mtrace("  user $userid: archived and removed $removed response(s)");
            } else {
                mtrace("  user $userid: would archive and remove response(s)");
            }
            $total++;
        }
    }
}

if ($execute && $total) {
    // Completion state is cached, make sure users see the reset straight away.
    cache::make('core', 'completion')->purge();
}

mtrace(($execute ? 'Done. ' : 'Dry run finished. ') . "$total user/feedback combination(s) " . ($execute ? 'fixed.' : 'affected.'));
