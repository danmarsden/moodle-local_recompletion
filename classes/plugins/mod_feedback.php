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
 * Feedback handler event.
 *
 * @package     local_recompletion
 * @copyright   2026 Enovation
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_recompletion\plugins;

use lang_string;

/**
 * Feedback handler event.
 *
 * @package    local_recompletion
 * @copyright  2026 Enovation
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_feedback {
    /**
     * Add params to form.
     * @param moodleform $mform
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public static function editingform($mform): void {
        $config = get_config('local_recompletion');

        $choices = [
            LOCAL_RECOMPLETION_NOTHING => get_string('donothing', 'local_recompletion'),
            LOCAL_RECOMPLETION_DELETE => get_string('delete', 'local_recompletion'),
        ];

        $mform->addElement('select', 'feedback', get_string('feedbackattempts', 'local_recompletion'), $choices);
        $mform->addHelpButton('feedback', 'feedbackattempts', 'local_recompletion');
        $mform->setDefault('feedback', $config->feedback ?? LOCAL_RECOMPLETION_NOTHING);

        $mform->addElement(
            'checkbox',
            'archivefeedback',
            get_string('archive', 'local_recompletion')
        );
        $mform->setDefault('archivefeedback', $config->archivefeedback ?? 1);

        $mform->disabledIf('feedback', 'enable', 'notchecked');
        $mform->disabledIf('archivefeedback', 'enable', 'notchecked');
        $mform->hideIf('archivefeedback', 'feedback', 'noteq', LOCAL_RECOMPLETION_DELETE);
    }

    /**
     * Add sitelevel settings for this plugin.
     *
     * @param admin_settingpage $settings
     */
    public static function settings($settings) {
        $choices = [
            LOCAL_RECOMPLETION_NOTHING => new lang_string('donothing', 'local_recompletion'),
            LOCAL_RECOMPLETION_DELETE => new lang_string('delete', 'local_recompletion'),
        ];

        $settings->add(new \admin_setting_configselect(
            'local_recompletion/feedback',
            new lang_string('feedbackattempts', 'local_recompletion'),
            new lang_string('feedbackattempts_help', 'local_recompletion'),
            LOCAL_RECOMPLETION_NOTHING,
            $choices
        ));

        $settings->add(new \admin_setting_configcheckbox(
            'local_recompletion/archivefeedback',
            new lang_string('archivefeedback', 'local_recompletion'),
            '',
            1
        ));
    }

    /**
     * Reset and archive feedback responses.
     *
     * Completed responses and any unfinished (temporary) responses of the user are removed.
     * The "Submit feedback" completion rule is evaluated from feedback_completed, so the rows
     * must be removed for the rule to become incomplete again.
     *
     * @param int $userid - user id
     * @param \stdClass $course - course record.
     * @param \stdClass $config - recompletion config.
     */
    public static function reset($userid, $course, $config) {
        if (empty($config->feedback) || $config->feedback != LOCAL_RECOMPLETION_DELETE) {
            return;
        }
        self::delete_user_responses($userid, $course->id, !empty($config->archivefeedback));
    }

    /**
     * Called after the activity completion records of the user have been removed by the reset.
     *
     * When the responses are kept, the "Submit feedback" rule is still met but the user's completion
     * record is gone, so the activity would show as not done and the user could not submit again.
     * Recalculate the completion state so that it matches the kept responses.
     *
     * Note: because of this recalculation a feedback that was already submitted shows as done again straight
     * after the reset, so to a user it may look like the activity completion was never reset. This is
     * intentional when "Feedback responses" is set to "Do nothing": the previous responses are kept and still
     * count as the submission. Without it the activity would show as not done while the "Submit feedback"
     * rule is met, and the user could not submit the feedback again ("You've already completed this activity").
     * To make users submit the feedback again after a reset, set "Feedback responses" to "Delete".
     *
     * @param int $userid - user id
     * @param \stdClass $course - course record.
     * @param \stdClass $config - recompletion config.
     */
    public static function post_reset($userid, $course, $config) {
        global $DB;

        if (!empty($config->feedback) && $config->feedback == LOCAL_RECOMPLETION_DELETE) {
            // Responses were removed, the activity correctly shows as not done and can be submitted again.
            return;
        }

        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return;
        }

        $modinfo = get_fast_modinfo($course, $userid);
        foreach ($modinfo->get_instances_of('feedback') as $cm) {
            // Manually tracked activities cannot be recalculated, Moodle only accepts complete or incomplete for them.
            if ($completion->is_enabled($cm) != COMPLETION_TRACKING_AUTOMATIC) {
                continue;
            }
            if ($DB->record_exists('feedback_completed', ['feedback' => $cm->instance, 'userid' => $userid])) {
                $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
            }
        }
    }

    /**
     * Delete (and optionally archive) the feedback responses of a user in a course.
     *
     * The archived answers are linked to the archived response by its own id (local_recompletion_fbc.id), the
     * original feedback_completed id is only kept for information.
     *
     * @param int $userid - user id
     * @param int $courseid - course id
     * @param bool $archive - archive the completed responses before deleting them.
     * @param int[] $feedbackids - limit to these feedback ids, empty for all feedbacks in the course.
     * @param int $submittedbefore - only remove responses last modified at or before this time, 0 for any time.
     * @return int Number of completed responses removed.
     */
    public static function delete_user_responses(
        int $userid,
        int $courseid,
        bool $archive,
        array $feedbackids = [],
        int $submittedbefore = 0
    ): int {
        global $DB;

        $params = ['userid' => $userid, 'course' => $courseid];
        $selectsql = 'userid = :userid AND feedback IN (SELECT id FROM {feedback} WHERE course = :course)';
        if (!empty($feedbackids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($feedbackids, SQL_PARAMS_NAMED, 'fb');
            $selectsql .= " AND feedback $insql";
            $params += $inparams;
        }
        if (!empty($submittedbefore)) {
            $selectsql .= ' AND timemodified <= :submittedbefore';
            $params['submittedbefore'] = $submittedbefore;
        }

        $transaction = $DB->start_delegated_transaction();

        // Only the rows read here are removed, a response submitted while this runs is left alone.
        $completeds = $DB->get_records_select('feedback_completed', $selectsql, $params);
        foreach ($completeds as $completedid => $completed) {
            if ($archive) {
                self::archive_response($completed, $courseid);
            }
            $DB->delete_records('feedback_value', ['completed' => $completedid]);
        }
        if (!empty($completeds)) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_keys($completeds));
            $DB->delete_records_select('feedback_completed', "id $insql", $inparams);
        }

        // Unfinished responses are not archived.
        if (empty($submittedbefore)) {
            $tmpids = array_keys($DB->get_records_select('feedback_completedtmp', $selectsql, $params, '', 'id'));
            if (!empty($tmpids)) {
                [$insql, $inparams] = $DB->get_in_or_equal($tmpids);
                $DB->delete_records_select('feedback_valuetmp', "completed $insql", $inparams);
                $DB->delete_records_select('feedback_completedtmp', "id $insql", $inparams);
            }
        }

        $transaction->allow_commit();

        return count($completeds);
    }

    /**
     * Archive a completed response and its answers.
     *
     * @param \stdClass $completed - feedback_completed record.
     * @param int $courseid - course id.
     */
    protected static function archive_response(\stdClass $completed, int $courseid): void {
        global $DB;

        $values = $DB->get_records('feedback_value', ['completed' => $completed->id]);

        $archived = clone $completed;
        $archived->originalcompletedid = $completed->id;
        $archived->course = $courseid;
        unset($archived->id);
        $archivedid = $DB->insert_record('local_recompletion_fbc', $archived);

        if (empty($values)) {
            return;
        }

        // Keep the question text, the question can be changed or deleted after the response was archived.
        $itemnames = $DB->get_records_list('feedback_item', 'id', array_column($values, 'item'), '', 'id, name');
        $records = [];
        foreach ($values as $value) {
            $record = clone $value;
            unset($record->id);
            $record->completed = $archivedid;
            $record->course = $courseid;
            $record->itemname = isset($itemnames[$value->item]) ? $itemnames[$value->item]->name : '';
            $records[] = $record;
        }
        $DB->insert_records('local_recompletion_fbv', $records);
    }
}
