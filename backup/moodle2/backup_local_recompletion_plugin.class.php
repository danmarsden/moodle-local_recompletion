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
 * Defines backup_local_recompletion class.
 *
 * @package     local_recompletion
 * @author      Dan Marsden
 * @copyright   2018 Catalyst IT
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Backup plugin class.
 *
 * @package    local_recompletion
 * @author     Dan Marsden http://danmarsden.com
 * @copyright  2018 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_recompletion_plugin extends backup_local_plugin {
    /**
     * Returns the format information to attach to course element.
     */
    protected function define_course_plugin_structure() {

        // Are we including usercompletion info in this backup.
        $usercompletion = $this->get_setting_value('userscompletion');

        $plugin = $this->get_plugin_element();
        $recompletion = new backup_nested_element($this->get_recommended_name());

        $recompletiondata = new backup_nested_element('recompletion_config', null, [
            'course', 'name', 'value']);

        // Handle Historical course completions.
        $cc = new backup_nested_element('course_completion');

        $coursecompletions = new backup_nested_element('coursecompletion', ['id'], [
            'userid', 'course', 'timeenrolled', 'timestarted', 'timecompleted', 'reaggregate',
        ]);

        // Now Handle historical course_completion_crit_compl table.
        $criteriacompletions = new backup_nested_element('course_completion_crit_completions');

        $criteriacomplete = new backup_nested_element('course_completion_crit_compl', ['id'], [
            'criteriaid', 'userid', 'gradefinal', 'unenrolled', 'timecompleted',
        ]);

        $completions = new backup_nested_element('completions');

        $completion = new backup_nested_element('completion', ['id'], [
            'userid', 'completionstate', 'viewed', 'timemodified', 'coursemoduleid', 'course']);

        $plugin->add_child($recompletion);
        $recompletion->add_child($recompletiondata);
        $recompletion->add_child($cc);
        $cc->add_child($coursecompletions);
        $cc->add_child($criteriacompletions);
        $criteriacompletions->add_child($criteriacomplete);
        $cc->add_child($completions);
        $completions->add_child($completion);

        // Set source to populate the data.
        $recompletiondata->set_source_table('local_recompletion_config', [
            'course' => backup::VAR_PARENTID]);

        // Only include the archive info if usercompletion is also being saved to backup.
        if ($usercompletion) {
            $coursecompletions->set_source_table('local_recompletion_cc', ['course' => backup::VAR_COURSEID]);
            $criteriacomplete->set_source_table('local_recompletion_cc_cc', ['course' => backup::VAR_COURSEID]);
            $completion->set_source_table('local_recompletion_cmc', ['course' => backup::VAR_COURSEID]);
        }
        $coursecompletions->annotate_ids('user', 'userid');
        $criteriacomplete->annotate_ids('user', 'userid');
        $criteriacomplete->annotate_ids('course_completion_criteria', 'criteriaid');
        $completion->annotate_ids('user', 'userid');
        $completion->annotate_ids('course_module', 'coursemoduleid');

        // Now deal with Quiz Archive tables.
        $quizgrades = new backup_nested_element('quizgrades');

        $grade = new backup_nested_element('grade', ['id'], [
            'userid', 'quiz', 'gradeval', 'timemodified', 'course']);

        $quizattempts = new backup_nested_element('quizattempts');

        $attempt = new backup_nested_element('attempt', ['id'], [
            'userid', 'attempt', 'uniqueid', 'layout', 'currentpage', 'preview', 'quiz',
            'state', 'timestart', 'timefinish', 'timemodified', 'timemodifiedoffline', 'timecheckstate', 'sumgrades', 'course']);

        $recompletion->add_child($quizgrades);
        $quizgrades->add_child($grade);
        $recompletion->add_child($quizattempts);
        $quizattempts->add_child($attempt);
        if ($usercompletion) {
            $attempt->set_source_table('local_recompletion_qa', ['course' => backup::VAR_COURSEID]);
            $grade->set_source_table('local_recompletion_qg', ['course' => backup::VAR_COURSEID]);
        }

        $attempt->annotate_ids('user', 'userid');
        $grade->annotate_ids('user', 'userid');

        // Now deal with Assign archive tables.
        $assignsubmissions = new backup_nested_element('assignsubmissions');
        $assignsubmission = new backup_nested_element('assignsubmission', ['id'], [
            'assignment', 'userid', 'timecreated', 'timemodified', 'timestarted', 'status', 'groupid',
            'attemptnumber', 'latest', 'course']);

        $recompletion->add_child($assignsubmissions);
        $assignsubmissions->add_child($assignsubmission);

        if ($usercompletion) {
            $assignsubmission->set_source_table('local_recompletion_as', ['course' => backup::VAR_COURSEID]);
        }

        $assignsubmission->annotate_ids('assign', 'assignment');
        $assignsubmission->annotate_ids('user', 'userid');
        if ($usercompletion) {
            $assignsubmission->annotate_files('local_recompletion', 'submission_files', 'id');
        }

        $assigngrades = new backup_nested_element('assigngrades');
        $assigngrade = new backup_nested_element('assigngrade', ['id'], [
            'assignment', 'userid', 'timecreated', 'timemodified', 'grader', 'grade',
            'penalty', 'attemptnumber', 'course']);

        $recompletion->add_child($assigngrades);
        $assigngrades->add_child($assigngrade);

        if ($usercompletion) {
            $assigngrade->set_source_table('local_recompletion_ag', ['course' => backup::VAR_COURSEID]);
        }

        $assigngrade->annotate_ids('assign', 'assignment');
        $assigngrade->annotate_ids('user', 'userid');
        $assigngrade->annotate_ids('user', 'grader');
        if ($usercompletion) {
            $assigngrade->annotate_files('local_recompletion', 'feedback_files', 'id');
            $assigngrade->annotate_files('local_recompletion', 'download', 'id');
            $assigngrade->annotate_files('local_recompletion', 'readonlypages', 'id');
        }

        $assignfeedbackcomments = new backup_nested_element('assignfeedbackcomments');
        $assignfeedbackcomment = new backup_nested_element('assignfeedbackcomment', ['id'], [
            'assignment', 'grade', 'userid', 'commenttext', 'commentformat', 'course']);

        $recompletion->add_child($assignfeedbackcomments);
        $assignfeedbackcomments->add_child($assignfeedbackcomment);

        if ($usercompletion) {
            $assignfeedbackcomment->set_source_table('local_recompletion_afc', ['course' => backup::VAR_COURSEID]);
        }

        $assignfeedbackcomment->annotate_ids('assign', 'assignment');
        $assignfeedbackcomment->annotate_ids('user', 'userid');

        $assignsubmissioncomments = new backup_nested_element('assignsubmissioncomments');
        $assignsubmissioncomment = new backup_nested_element('assignsubmissioncomment', ['id'], [
            'assignment', 'submission', 'userid', 'content', 'format', 'timecreated',
            'component', 'commentarea', 'course']);

        $recompletion->add_child($assignsubmissioncomments);
        $assignsubmissioncomments->add_child($assignsubmissioncomment);

        if ($usercompletion) {
            $assignsubmissioncomment->set_source_table('local_recompletion_asc', ['course' => backup::VAR_COURSEID]);
        }

        $assignsubmissioncomment->annotate_ids('assign', 'assignment');
        $assignsubmissioncomment->annotate_ids('user', 'userid');

        // Now deal with SCORM archive tables.
        $scormattempts = new backup_nested_element('scormattempts');

        $scormattempt = new backup_nested_element('scormattempt', ['id'], [
            'scormid', 'userid', 'attempt', 'courseid']);

        $recompletion->add_child($scormattempts);
        $scormattempts->add_child($scormattempt);

        if ($usercompletion) {
            $scormattempt->set_source_table('local_recompletion_sa', ['courseid' => backup::VAR_COURSEID]);
        }
        $scormattempt->annotate_ids('user', 'userid');

        $scotracks = new backup_nested_element('scormtracks');

        $scotrack = new backup_nested_element('sco_track', ['id'], [
            'scoid', 'attemptid', 'elementid', 'value', 'courseid', 'timemodified']);

        $recompletion->add_child($scotracks);
        $scotracks->add_child($scotrack);

        if ($usercompletion) {
            $scotrack->set_source_table('local_recompletion_ssv', ['courseid' => backup::VAR_COURSEID]);
        }
        // Now deal with choice archive tables.
        $choiceanswers = new backup_nested_element('choiceanswers');

        $choiceanswer = new backup_nested_element('choiceanswer', ['id'], [
            'choiceid', 'userid', 'optionid', 'timemodified', 'choice']);

        $recompletion->add_child($choiceanswers);
        $choiceanswers->add_child($choiceanswer);

        if ($usercompletion) {
            $choiceanswer->set_source_table('local_recompletion_cha', ['course' => backup::VAR_COURSEID]);
        }
        $choiceanswer->annotate_ids('user', 'userid');

        // Now deal with feedback archive tables.
        $feedbackcompleteds = new backup_nested_element('feedbackcompleteds');
        $feedbackcompleted = new backup_nested_element('feedbackcompleted', ['id'], [
            'originalcompletedid', 'feedback', 'userid', 'timemodified', 'random_response',
            'anonymous_response', 'courseid']);

        $recompletion->add_child($feedbackcompleteds);
        $feedbackcompleteds->add_child($feedbackcompleted);

        $feedbackvalues = new backup_nested_element('feedbackvalues');
        $feedbackvalue = new backup_nested_element('feedbackvalue', ['id'], [
            'course_id', 'item', 'completed', 'tmp_completed', 'value', 'itemname']);

        $recompletion->add_child($feedbackvalues);
        $feedbackvalues->add_child($feedbackvalue);

        if ($usercompletion) {
            $feedbackcompleted->set_source_table('local_recompletion_fbc', ['course' => backup::VAR_COURSEID]);
            $feedbackvalue->set_source_table('local_recompletion_fbv', ['course' => backup::VAR_COURSEID]);
        }
        $feedbackcompleted->annotate_ids('user', 'userid');

        // Now deal with hvp archive tables.
        $hvpattempts = new backup_nested_element('hvpattempts');
        $hvpattempt = new backup_nested_element('hvpattempt', ['id'], [
            'user_id', 'hvp_id', 'sub_content_id', 'data_id', 'data', 'preloaded', 'delete_on_content_change', 'course']);

        $recompletion->add_child($hvpattempts);
        $hvpattempts->add_child($hvpattempt);

        if ($usercompletion) {
            $hvpattempt->set_source_table('local_recompletion_hvp', ['course' => backup::VAR_COURSEID]);
        }
        $hvpattempt->annotate_ids('user', 'user_id');

        // Now deal with h5p table.
        $h5ps = new backup_nested_element('h5ps');
        $h5p = new backup_nested_element('h5p', ['id'], [
            'originalattemptid', 'h5pactivityid', 'userid', 'timecreated', 'timemodified',
            'rawscore', 'maxscore', 'scaled', 'duration', 'completion', 'success', 'course']);

        // Now deal with h5p results table.
        $h5presults = new backup_nested_element('h5presults');
        $h5presult = new backup_nested_element('h5presult', ['id'], [
            'attemptid', 'subcontent', 'timecreated', 'interactiontype', 'description',
            'correctpattern', 'response', 'additionals', 'rawscore', 'maxscore', 'duration', 'completion', 'success', 'course']);

        $recompletion->add_child($h5ps);
        $h5ps->add_child($h5p);
        $h5p->add_child($h5presults);
        $h5presults->add_child($h5presult);

        if ($usercompletion) {
            $h5p->set_source_table('local_recompletion_h5p', ['course' => backup::VAR_COURSEID]);
            $h5presult->set_source_table(
                'local_recompletion_h5pr',
                ['course' => backup::VAR_COURSEID, 'attemptid' => backup::VAR_PARENTID]
            );
        }

        $h5p->annotate_ids('user', 'userid');

        // Now deal with lesson archive tables.
        $lessonattempts = new backup_nested_element('lessonattempts');
        $lessonattempt = new backup_nested_element('lessonattempt', ['id'], [
            'lessonid', 'pageid', 'userid', 'answerid', 'retry', 'correct', 'useranswer', 'timeseen', 'course']);

        $recompletion->add_child($lessonattempts);
        $lessonattempts->add_child($lessonattempt);

        if ($usercompletion) {
            $lessonattempt->set_source_table('local_recompletion_la', ['course' => backup::VAR_COURSEID]);
        }
        $lessonattempt->annotate_ids('user', 'userid');

        $lessongrades = new backup_nested_element('lessongrades');
        $lessongrade = new backup_nested_element('lessongrade', ['id'], [
            'lessonid', 'userid', 'grade', 'late', 'completed', 'course']);

        $recompletion->add_child($lessongrades);
        $lessongrades->add_child($lessongrade);

        if ($usercompletion) {
            $lessongrade->set_source_table('local_recompletion_lg', ['course' => backup::VAR_COURSEID]);
        }
        $lessongrade->annotate_ids('user', 'userid');

        $lessontimers = new backup_nested_element('lessontimers');
        $lessontimer = new backup_nested_element('lessontimer', ['id'], [
            'lessonid', 'userid', 'starttime', 'lessontime', 'completed', 'timemodifiedoffline', 'course']);

        $recompletion->add_child($lessontimers);
        $lessontimers->add_child($lessontimer);

        if ($usercompletion) {
            $lessontimer->set_source_table('local_recompletion_lt', ['course' => backup::VAR_COURSEID]);
        }
        $lessontimer->annotate_ids('user', 'userid');

        $lessonbraches = new backup_nested_element('lessonbraches');
        $lessonbranch = new backup_nested_element('lessonbranch', ['id'], [
            'lessonid', 'userid', 'pageid', 'retry', 'flag', 'timeseen', 'nextpageid', 'course']);

        $recompletion->add_child($lessonbraches);
        $lessonbraches->add_child($lessonbranch);

        if ($usercompletion) {
            $lessonbranch->set_source_table('local_recompletion_lb', ['course' => backup::VAR_COURSEID]);
        }
        $lessonbranch->annotate_ids('user', 'userid');

        $lessonoverrides = new backup_nested_element('lessonoverrides');
        $lessonoverride = new backup_nested_element('lessonoverride', ['id'], [
            'lessonid', 'groupid', 'userid', 'available', 'deadline', 'timelimit',
            'review', 'maxattempts', 'retake', 'password', 'course']);

        $recompletion->add_child($lessonoverrides);
        $lessonoverrides->add_child($lessonoverride);

        if ($usercompletion) {
            $lessonoverride->set_source_table('local_recompletion_lo', ['course' => backup::VAR_COURSEID]);
        }
        $lessonoverride->annotate_ids('user', 'userid');

        // Now deal with hotpot archive tables.
        $hotpotattempts = new backup_nested_element('hotpotattempts');
        $hotpotattempt = new backup_nested_element('hotpotattempt', ['id'], [
            'hotpotid', 'userid', 'starttime', 'endtime', 'score', 'penalties', 'attempt', 'timestart',
            'timefinish', 'status', 'clickreportid', 'timemodified', 'course']);

        $recompletion->add_child($hotpotattempts);
        $hotpotattempts->add_child($hotpotattempt);

        if ($usercompletion) {
            $hotpotattempt->set_source_table('local_recompletion_hpa', ['course' => backup::VAR_COURSEID]);
        }
        $hotpotattempt->annotate_ids('user', 'userid');

        // Now deal mod_certificate archive table.
        $certificates = new backup_nested_element('certificates');
        $certificate = new backup_nested_element('certificate', ['id'], [
            'userid', 'certificateid', 'code', 'timecreated', 'printdate', 'course']);

        $recompletion->add_child($certificates);
        $certificates->add_child($certificate);

        if ($usercompletion) {
            $certificate->set_source_table('local_recompletion_cert', ['course' => backup::VAR_COURSEID]);
        }
        $certificate->annotate_ids('user', 'userid');

        return $plugin;
    }
}
