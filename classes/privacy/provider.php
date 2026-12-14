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
 * local_recompletion Data provider.
 *
 * @package    local_recompletion
 * @author     Dan Marsden <dan@danmarsden.com>
 * @copyright  2018 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_recompletion\privacy;

use context;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\{writer, transform, helper, contextlist, approved_contextlist, approved_userlist, userlist};
use stdClass;

/**
 * Data provider for local_recompletion.
 *
 * @author     Dan Marsden <dan@danmarsden.com>
 * @copyright  2018 Catalyst IT
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Returns meta data about this system.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_recompletion_cc', [
            'userid' => 'privacy:metadata:userid',
            'course' => 'privacy:metadata:course',
            'timeenrolled' => 'privacy:metadata:timeenrolled',
            'timestarted' => 'privacy:metadata:timestarted',
            'timecompleted' => 'privacy:metadata:timecompleted',
            'reaggregate' => 'privacy:metadata:reaggregate',
        ], 'privacy:metadata:local_recompletion_cc');

        $collection->add_database_table('local_recompletion_cmc', [
            'userid' => 'privacy:metadata:userid',
            'coursemoduleid' => 'privacy:metadata:coursemoduleid',
            'completionstate' => 'privacy:metadata:completionstate',
            'viewed' => 'privacy:metadata:viewed',
            'overrideby' => 'privacy:metadata:overrideby',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:local_recompletion_cmc');

        $collection->add_database_table('local_recompletion_cmv', [
            'userid' => 'privacy:metadata:userid',
            'coursemoduleid' => 'privacy:metadata:coursemoduleid',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:local_recompletion_cmv');

        $collection->add_database_table('local_recompletion_cc_cc', [
            'userid' => 'privacy:metadata:userid',
            'course' => 'privacy:metadata:course',
            'gradefinal' => 'privacy:metadata:gradefinal',
            'unenroled' => 'privacy:metadata:unenroled',
            'timecompleted' => 'privacy:metadata:timecompleted',
        ], 'privacy:metadata:local_recompletion_cc_cc');

        $collection->add_database_table('local_recompletion_qa', [
            'attempt'               => 'privacy:metadata:quiz_attempts:attempt',
            'currentpage'           => 'privacy:metadata:quiz_attempts:currentpage',
            'preview'               => 'privacy:metadata:quiz_attempts:preview',
            'state'                 => 'privacy:metadata:quiz_attempts:state',
            'timestart'             => 'privacy:metadata:quiz_attempts:timestart',
            'timefinish'            => 'privacy:metadata:quiz_attempts:timefinish',
            'timemodified'          => 'privacy:metadata:quiz_attempts:timemodified',
            'timemodifiedoffline'   => 'privacy:metadata:quiz_attempts:timemodifiedoffline',
            'timecheckstate'        => 'privacy:metadata:quiz_attempts:timecheckstate',
            'sumgrades'             => 'privacy:metadata:quiz_attempts:sumgrades',
        ], 'privacy:metadata:quiz_attempts');

        $collection->add_database_table('local_recompletion_qg', [
            'quiz'                  => 'privacy:metadata:quiz_grades:quiz',
            'userid'                => 'privacy:metadata:quiz_grades:userid',
            'grade'                 => 'privacy:metadata:quiz_grades:grade',
            'timemodified'          => 'privacy:metadata:quiz_grades:timemodified',
        ], 'privacy:metadata:quiz_grades');

        $collection->add_database_table('local_recompletion_as', [
            'assignment' => 'privacy:metadata:assignment',
            'userid' => 'privacy:metadata:userid',
            'timecreated' => 'privacy:metadata:timecreated',
            'timemodified' => 'privacy:metadata:timemodified',
            'timestarted' => 'privacy:metadata:timestarted',
            'status' => 'privacy:metadata:status',
            'groupid' => 'privacy:metadata:groupid',
            'attemptnumber' => 'privacy:metadata:attemptnumber',
            'latest' => 'privacy:metadata:latest',
            'course' => 'privacy:metadata:course',
        ], 'privacy:metadata:local_recompletion_as');

        $collection->add_database_table('local_recompletion_ag', [
            'assignment' => 'privacy:metadata:assignment',
            'userid' => 'privacy:metadata:userid',
            'timecreated' => 'privacy:metadata:timecreated',
            'timemodified' => 'privacy:metadata:timemodified',
            'grader' => 'privacy:metadata:grader',
            'grade' => 'privacy:metadata:grade',
            'penalty' => 'privacy:metadata:penalty',
            'attemptnumber' => 'privacy:metadata:attemptnumber',
            'course' => 'privacy:metadata:course',
        ], 'privacy:metadata:local_recompletion_ag');

        $collection->add_database_table('local_recompletion_afc', [
            'assignment' => 'privacy:metadata:assignment',
            'grade' => 'privacy:metadata:grade',
            'userid' => 'privacy:metadata:userid',
            'commenttext' => 'privacy:metadata:commenttext',
            'commentformat' => 'privacy:metadata:commentformat',
            'course' => 'privacy:metadata:course',
        ], 'privacy:metadata:local_recompletion_afc');

        $collection->add_database_table('local_recompletion_asc', [
            'assignment' => 'privacy:metadata:assignment',
            'submission' => 'privacy:metadata:submission',
            'userid' => 'privacy:metadata:userid',
            'content' => 'privacy:metadata:content',
            'format' => 'privacy:metadata:format',
            'timecreated' => 'privacy:metadata:timecreated',
            'component' => 'privacy:metadata:component',
            'commentarea' => 'privacy:metadata:commentarea',
            'course' => 'privacy:metadata:course',
        ], 'privacy:metadata:local_recompletion_asc');

        $collection->add_database_table('local_recompletion_sa', [
            'userid' => 'privacy:metadata:userid',
            'scormid' => 'privacy:metadata:scormid',
            'courseid' => 'privacy:metadata:course',
        ], 'privacy:metadata:scorm_attempt');

        $collection->add_database_table('local_recompletion_ssv', [
            'userid' => 'privacy:metadata:userid',
            'attemptid' => 'privacy:metadata:attempt',
            'elementid' => 'privacy:metadata:scoes_value:element',
            'value' => 'privacy:metadata:scoes_value:value',
            'timemodified' => 'privacy:metadata:timemodified',
            'courseid' => 'privacy:metadata:course',
        ], 'privacy:metadata:scorm_scoes_value');

        $collection->add_database_table('local_recompletion_ltia', [
            'toolid' => 'privacy:metadata:local_recompletion_ltia:toolid',
            'userid' => 'privacy:metadata:local_recompletion_ltia:userid',
            'lastgrade' => 'privacy:metadata:local_recompletion_ltia:lastgrade',
            'lastaccess' => 'privacy:metadata:local_recompletion_ltia:lastaccess',
            'timecreated' => 'privacy:metadata:local_recompletion_ltia:timecreated',
        ], 'privacy:metadata:local_recompletion_ltia');

        $collection->add_database_table('local_recompletion_qr', [
            'questionnaireid' => 'privacy:metadata:local_recompletion_qr:questionnaireid',
            'userid' => 'privacy:metadata:userid',
            'submitted' => 'privacy:metadata:local_recompletion_qr:submitted',
            'complete' => 'privacy:metadata:local_recompletion_qr:complete',
            'grade' => 'privacy:metadata:local_recompletion_qr:grade',
        ], 'privacy:metadata:local_recompletion_qr');

        $collection->add_database_table('local_recompletion_cha', [
            'choiceid' => 'privacy:metadata:local_recompletion_cha:choiceid',
            'userid' => 'privacy:metadata:userid',
            'optionid' => 'privacy:metadata:local_recompletion_cha:optionid',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:local_recompletion_cha');

        $collection->add_database_table('local_recompletion_fbc', [
            'feedback' => 'privacy:metadata:local_recompletion_fbc:feedback',
            'userid' => 'privacy:metadata:userid',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:local_recompletion_fbc');

        $collection->add_database_table('local_recompletion_fbv', [
            'item' => 'privacy:metadata:local_recompletion_fbv:item',
            'value' => 'privacy:metadata:local_recompletion_fbv:value',
        ], 'privacy:metadata:local_recompletion_fbv');

        $collection->add_database_table('local_recompletion_ccert_is', [
            'userid' => 'privacy:metadata:userid',
            'emailed' => 'privacy:metadata:local_recompletion_ccert_is:emailed',
            'timecreated' => 'privacy:metadata:local_recompletion_ccert_is:timecreated',
            'course' => 'privacy:metadata:course',
        ], 'privacy:metadata:local_recompletion_ccert_is');

        $collection->add_database_table('local_recompletion_hvp', [
            'user_id' => 'privacy:metadata:userid',
            'hvp_id' => 'privacy:metadata:local_recompletion_hvp:hvp_id',
            'data' => 'privacy:metadata:local_recompletion_hvp:data',
            'course' => 'privacy:metadata:course',
        ], 'privacy:metadata:local_recompletion_hvp');

        $collection->add_database_table('local_recompletion_h5p', [
            'userid' => 'privacy:metadata:userid',
            'attempt' => 'privacy:metadata:attempt',
            'timecreated' => 'privacy:metadata:timecreated',
            'timemodified' => 'privacy:metadata:timemodified',
            'rawscore' => 'privacy:metadata:rawscore',
        ], 'privacy:metadata:local_recompletion_h5p');

        $collection->add_database_table('local_recompletion_h5pr', [
            'attempt' => 'privacy:metadata:attempt',
            'timecreated' => 'privacy:metadata:timecreated',
            'rawscore' => 'privacy:metadata:rawscore',
        ], 'privacy:metadata:local_recompletion_h5pr');

        $collection->add_database_table('local_recompletion_la', [
            'correct' => 'privacy:metadata:correct',
            'useranswer' => 'privacy:metadata:useranswer',
        ], 'privacy:metadata:local_recompletion_la');

        $collection->add_database_table('local_recompletion_lg', [
            'grade' => 'privacy:metadata:grade',
        ], 'privacy:metadata:local_recompletion_lg');

        $collection->add_database_table('local_recompletion_lt', [
            'starttime' => 'privacy:metadata:starttime',
            'lessontime' => 'privacy:metadata:lessontime',
        ], 'privacy:metadata:local_recompletion_lt');

        $collection->add_database_table('local_recompletion_lb', [
            'flag' => 'privacy:metadata:flag',
        ], 'privacy:metadata:local_recompletion_lb');

        $collection->add_database_table('local_recompletion_lo', [
            'deadline' => 'privacy:metadata:deadline',
            'maxattempts' => 'privacy:metadata:maxattempts',
            'retake' => 'privacy:metadata:retake',
        ], 'privacy:metadata:local_recompletion_lo');

        $collection->add_database_table('local_recompletion_hpa', [
            'userid' => 'privacy:metadata:userid',
            'starttime' => 'privacy:metadata:starttime',
            'endtime' => 'privacy:metadata:endtime',
            'score' => 'privacy:metadata:score',
        ], 'privacy:metadata:local_recompletion_hpa');

        $collection->add_database_table('local_recompletion_cert', [
            'userid' => 'privacy:metadata:userid',
            'timecreated' => 'privacy:metadata:local_recompletion_cert:timecreated',
            'course' => 'privacy:metadata:course',
        ], 'privacy:metadata:local_recompletion_cert');

        return $collection;
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                return;
            }
            $params = ['userid' => $userid, 'course' => $context->instanceid];
            $records = $DB->get_records('local_recompletion_cc', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'course_completion'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_cc_cc', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'course_completion_criteria_compl'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_cmc', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'course_module_completion'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_cmv', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'course_module_completion'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_qa', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'quiz_attempts'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_qg', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'quiz_grades'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_as', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'assign_submission'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_ag', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'assign_grades'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $sql = "SELECT afc.*
                      FROM {local_recompletion_afc} afc
                      JOIN {local_recompletion_ag} ag ON ag.id = afc.grade
                     WHERE ag.course = :course AND ag.userid = :userid";
            $records = $DB->get_records_sql($sql, $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'assign_feedback_comments'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $sql = "SELECT ascm.*
                      FROM {local_recompletion_asc} ascm
                      JOIN {local_recompletion_as} ass ON ass.id = ascm.submission
                     WHERE ass.course = :course AND ass.userid = :userid";
            $records = $DB->get_records_sql($sql, $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'assign_submission_comments'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

                $sql = "SELECT v.id, v.scoid, v.attemptid, e.element, v.courseid AS course, v.timemodified
                    FROM {local_recompletion_ssv} v
                    JOIN {scorm_element} e ON e.id = v.elementid
                    JOIN {local_recompletion_sa} sa ON sa.id = v.attemptid
                    WHERE v.courseid = :course AND sa.userid = :userid";
            $records = $DB->get_records_sql($sql, $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'scorm_tracks'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_ltia', ['userid' => $userid]);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'enrol_lti_users'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_qr', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'recompletion_qr'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_cha', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'recompletion_cha'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_fbc', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                $values = $DB->get_records('local_recompletion_fbv', [
                    'course' => $record->course,
                    'completed' => $record->originalcompletedid,
                ]);
                $record->values = array_values($values);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'recompletion_fbc', $record->id],
                    (object) $record
                );
            }

            $records = $DB->get_records('local_recompletion_hvp', ['user_id' => $userid, 'course' => $context->instanceid]);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'recompletion_hvp'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $record)]
                );
            }

            $sql = "SELECT har.id,
                       ha.attempt,
                       har.description,
                       har.interactiontype,
                       har.response,
                       har.additionals,
                       har.rawscore,
                       har.maxscore,
                       har.duration,
                       har.timecreated,
                       ha.course
                  FROM {local_recompletion_h5pr} har
                  JOIN {local_recompletion_h5p} ha ON har.attemptid = ha.id
                 WHERE ha.course = :course
                   AND ha.userid = :userid";

            $records = $DB->get_records($sql, $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'recompletion_h5pr'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $record)]
                );
            }

            $records = $DB->get_records('local_recompletion_la', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'lesson_attempts'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_lg', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'lesson_grades'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_lt', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'lesson_timer'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_lb', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'lesson_branch'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_lo', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'lesson_overrides'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_hpa', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'hotpot_attempts'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }

            $records = $DB->get_records('local_recompletion_cert', $params);
            foreach ($records as $record) {
                $context = \context_course::instance($record->course);
                writer::with_context($context)->export_data(
                    [get_string('recompletion', 'local_recompletion'), 'certificate_issues'],
                    (object)[array_map([self::class, 'transform_db_row_to_session_data'], $records)]
                );
            }
        }
    }

    /**
     * Helper function to transform a row from the database in to session data to export.
     *
     * The properties of the "dbrow" are very specific to the result of the SQL from
     * the export_user_data function.
     *
     * @param stdClass $dbrow A row from the database containing session information.
     * @return stdClass The transformed row.
     */
    private static function transform_db_row_to_session_data(stdClass $dbrow): stdClass {
        $times = ['timeenrolled', 'timestarted', 'timecompleted', 'timemodified', 'timemodifiedoffline',
            'timestart', 'timefinish', 'timeseen', 'starttime', 'endtime', 'timecreated'];
        foreach ($times as $time) {
            if (isset($dbrow->$time) && (!empty($dbrow->$time))) {
                $dbrow->$time = transform::datetime($dbrow->$time);
            }
        }

        return $dbrow;
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param context $context The specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if (!$context instanceof \context_course) {
            return;
        }
        $courseid = $context->instanceid;

        $params = ['course' => $courseid];
        $paramsid = ['courseid' => $courseid];
        $DB->delete_records('local_recompletion_cc', $params);
        $DB->delete_records('local_recompletion_cc_cc', $params);
        $DB->delete_records('local_recompletion_cmc', $params);
        $DB->delete_records('local_recompletion_cmv', $params);
        $DB->delete_records('local_recompletion_qa', $params);
        $DB->delete_records('local_recompletion_qg', $params);
        $DB->delete_records('local_recompletion_afc', $params);
        $DB->delete_records('local_recompletion_asc', $params);
        $DB->delete_records('local_recompletion_as', $params);
        $DB->delete_records('local_recompletion_ag', $params);
        $DB->delete_records('local_recompletion_ssv', $paramsid);
        $DB->delete_records('local_recompletion_sa', $paramsid);
        $DB->delete_records('local_recompletion_qr', $params);
        $DB->delete_records('local_recompletion_cha', $params);
        $DB->delete_records('local_recompletion_fbv', $params);
        $DB->delete_records('local_recompletion_fbc', $params);
        $DB->delete_records('local_recompletion_hvp', $params);
        $DB->delete_records('local_recompletion_la', $params);
        $DB->delete_records('local_recompletion_lg', $params);
        $DB->delete_records('local_recompletion_lt', $params);
        $DB->delete_records('local_recompletion_lb', $params);
        $DB->delete_records('local_recompletion_lo', $params);
        $DB->delete_records('local_recompletion_hpa', $params);
        $DB->delete_records('local_recompletion_cert', $params);

        self::delete_hp5_activity_records($courseid);
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user information to delete information for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }
            $courseid = $context->instanceid;
            $params = ['userid' => $userid, 'course' => $courseid];
            $DB->delete_records('local_recompletion_cc', $params);
            $DB->delete_records('local_recompletion_cc_cc', $params);
            $DB->delete_records('local_recompletion_cmc', $params);
            $DB->delete_records('local_recompletion_cmv', $params);
            $DB->delete_records('local_recompletion_qa', $params);
            $DB->delete_records('local_recompletion_qg', $params);
            $DB->delete_records_select(
                'local_recompletion_afc',
                'grade IN (SELECT id FROM {local_recompletion_ag} WHERE userid = :userid AND course = :course)',
                $params
            );
            $DB->delete_records_select(
                'local_recompletion_asc',
                'submission IN (SELECT id FROM {local_recompletion_as} WHERE userid = :userid AND course = :course)',
                $params
            );
            $DB->delete_records('local_recompletion_as', $params);
            $DB->delete_records('local_recompletion_ag', $params);
            $DB->delete_records_select(
                'local_recompletion_ssv',
                'attemptid in (SELECT id
                                                        FROM {local_recompletion_sa}
                                                       WHERE userid = :userid AND courseid = :course)',
                $params
            );
            $DB->delete_records('local_recompletion_sa', ['userid' => $userid, 'courseid' => $courseid]);
            $DB->delete_records('local_recompletion_ltia', ['userid' => $userid]);
            $DB->delete_records('local_recompletion_qr', $params);
            $DB->delete_records('local_recompletion_cha', $params);
            $DB->delete_records_select(
                'local_recompletion_fbv',
                'course = :course AND completed IN (SELECT originalcompletedid FROM {local_recompletion_fbc}
                                                     WHERE userid = :userid AND course = :course2)',
                $params + ['course2' => $courseid]
            );
            $DB->delete_records('local_recompletion_fbc', $params);
            $DB->delete_records('local_recompletion_hvp', ['user_id' => $userid, 'course' => $courseid]);
            self::delete_hp5_activity_records($courseid, $userid);
            $DB->delete_records('local_recompletion_la', $params);
            $DB->delete_records('local_recompletion_lg', $params);
            $DB->delete_records('local_recompletion_lt', $params);
            $DB->delete_records('local_recompletion_lb', $params);
            $DB->delete_records('local_recompletion_lo', $params);
            $DB->delete_records('local_recompletion_hpa', $params);
            $DB->delete_records('local_recompletion_cert', $params);
        }
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid The user to search.
     * @return contextlist $contextlist The contextlist containing the list of contexts used in this plugin.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new \core_privacy\local\request\contextlist();

        $params = ['contextlevel' => CONTEXT_COURSE, 'userid' => $userid];
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_cc} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_cc_cc} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_cmc} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_qa} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_qg} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
              FROM {course} c
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              JOIN {local_recompletion_as} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
              FROM {course} c
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              JOIN {local_recompletion_ag} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
          $sql = "SELECT ctx.id
              FROM {course} c
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              JOIN {local_recompletion_ag} ag ON ag.course = c.id and ag.userid = :userid
              JOIN {local_recompletion_afc} afc ON afc.grade = ag.id";
          $contextlist->add_from_sql($sql, $params);
          $sql = "SELECT ctx.id
              FROM {course} c
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              JOIN {local_recompletion_as} ass ON ass.course = c.id and ass.userid = :userid
              JOIN {local_recompletion_asc} ascm ON ascm.submission = ass.id";
          $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_sa} rc ON rc.courseid = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_qr} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_cha} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_fbc} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_hvp} rc ON rc.course = c.id and rc.user_id = :userid";
        $contextlist->add_from_sql($sql, $params);
        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_h5p} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_la} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_lg} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_lt} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_lb} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_lo} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_hpa} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        $sql = "SELECT ctx.id
                  FROM {course} c
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {local_recompletion_cert} rc ON rc.course = c.id and rc.userid = :userid";
        $contextlist->add_from_sql($sql, $params);

        return $contextlist;
    }
    /**
     * Get the list of users who have data within a context.
     *
     * @param   userlist    $userlist   The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }

        $params = ['contextlevel' => CONTEXT_COURSE, 'contextid' => $context->id];
        $sql = "SELECT rc.userid
                  FROM {local_recompletion_cc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_cc_cc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_cmc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_qa} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_qg} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
              FROM {local_recompletion_as} rc
              JOIN {course} c ON rc.course = c.id
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
              FROM {local_recompletion_ag} rc
              JOIN {course} c ON rc.course = c.id
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

          $sql = "SELECT ag.userid
              FROM {local_recompletion_afc} afc
              JOIN {local_recompletion_ag} ag ON ag.id = afc.grade
              JOIN {course} c ON afc.course = c.id
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              WHERE ctx.id = :contextid";
          $userlist->add_from_sql('userid', $sql, $params);

          $sql = "SELECT ass.userid
              FROM {local_recompletion_asc} ascm
              JOIN {local_recompletion_as} ass ON ass.id = ascm.submission
              JOIN {course} c ON ascm.course = c.id
              JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
              WHERE ctx.id = :contextid";
          $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_sa} rc
                  JOIN {course} c ON rc.courseid = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_qr} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_cha} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_fbc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.user_id
                  FROM {local_recompletion_hvp} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('user_id', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_h5p} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_la} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_lg} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_lt} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_lb} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_lo} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_hpa} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT rc.userid
                  FROM {local_recompletion_cert} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid";
        $userlist->add_from_sql('userid', $sql, $params);
    }
    /**
     * Delete multiple users within a single context.
     *
     * @param   approved_userlist       $userlist The approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }
        // Prepare SQL to gather all completed IDs.
        $userids = $userlist->get_userids();
        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params = array_merge($inparams, ['contextlevel' => CONTEXT_COURSE, 'contextid' => $context->id]);

        // Should probably make this simpler using some helper functions... but for now...

        $sql = "SELECT rc.id
                  FROM {local_recompletion_cc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_cc', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_cc_cc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_cc_cc', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_cmc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_cmc', "id $sql", $params);

        $sql = "SELECT rv.id
                  FROM {local_recompletion_cmv} rv
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rv.userid $insql";
        $DB->delete_records_select('local_recompletion_cmv', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_qa} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_qa', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_qg} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_qg', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_afc} rc
                  JOIN {local_recompletion_ag} ag ON ag.id = rc.grade
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND ag.userid $insql";
        $DB->delete_records_select('local_recompletion_afc', "id IN ($sql)", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_asc} rc
                  JOIN {local_recompletion_as} ass ON ass.id = rc.submission
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND ass.userid $insql";
        $DB->delete_records_select('local_recompletion_asc', "id IN ($sql)", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_as} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_as', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_ag} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_ag', "id $sql", $params);

        $sql = "SELECT rc.id
              FROM {local_recompletion_ssv} rc
              JOIN {local_recompletion_sa} sa on sa.id = rc.attemptid
                  JOIN {course} c ON rc.courseid = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND sa.userid $insql";
        $DB->delete_records_select('local_recompletion_ssv', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_sa} rc
                  JOIN {course} c ON rc.courseid = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_sa', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_ltia} rc
                  WHERE rc.userid $insql";
        $DB->delete_records_select('local_recompletion_ltia', "id $sql", $inparams);

                $sql = "SELECT rc.id
                  FROM {local_recompletion_qr} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_qr', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_cha} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_cha', "id $sql", $params);

        $sql = "SELECT rc.originalcompletedid
                  FROM {local_recompletion_fbc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select(
            'local_recompletion_fbv',
            "course = :fbvcourse AND completed IN ($sql)",
            $params + ['fbvcourse' => $context->instanceid]
        );

        $sql = "SELECT rc.id
                  FROM {local_recompletion_fbc} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_fbc', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_hvp} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.user_id $insql";
        $params = array_merge($inparams, ['contextlevel' => CONTEXT_COURSE, 'contextid' => $context->id]);
        $DB->delete_records_select('local_recompletion_hvp', "id $sql", $params);

        foreach ($userids as $userid) {
            self::delete_hp5_activity_records($context->instanceid, $userid);
        }

        $sql = "SELECT rc.id
                  FROM {local_recompletion_la} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_la', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_lg} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_lg', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_lt} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_lt', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_lb} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_lb', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_lo} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_lo', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_hpa} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_hpa', "id $sql", $params);

        $sql = "SELECT rc.id
                  FROM {local_recompletion_cert} rc
                  JOIN {course} c ON rc.course = c.id
                  JOIN {context} ctx ON c.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  WHERE ctx.id = :contextid AND rc.userid $insql";
        $DB->delete_records_select('local_recompletion_cert', "id $sql", $params);
    }

    /**
     * Wipe all attempt data for specific course and an optional user.
     *
     * @param int $courseid a course_id
     * @param int|null $userid a user id
     */
    private static function delete_hp5_activity_records(int $courseid, int $userid = null): void {
        global $DB;

        $where = 'a.course = :course';
        $conditions = ['course' => $courseid];
        if (!empty($userid)) {
            $where .= ' AND a.userid = :userid';
            $conditions['userid'] = $userid;
        }

        $DB->delete_records_select('local_recompletion_h5pr', "attemptid IN (
                SELECT a.id
                FROM {local_recompletion_h5p} a
                WHERE $where)", $conditions);

        $DB->delete_records('local_recompletion_h5p', $conditions);
    }
}
