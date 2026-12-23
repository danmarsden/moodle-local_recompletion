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
 * Defines restore_local_recompletion class.
 *
 * @package     local_recompletion
 * @author      Dan Marsden
 * @copyright   2018 Catalyst IT
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore plugin class.
 *
 * @package    local_recompletion
 * @author     Dan Marsden http://danmarsden.com
 * @copyright  2018 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_recompletion_plugin extends restore_local_plugin {
    /**
     * Returns the paths to be handled by the plugin at course level.
     */
    protected function define_course_plugin_structure() {
        $paths = [];

        $elepath = $this->get_pathfor('/');
        $paths[] = new restore_path_element('recompletion', $elepath . '/recompletion_config');
        $paths[] = new restore_path_element('recompletion_cc', $elepath . '/course_completion/coursecompletion');
        $paths[] = new restore_path_element(
            'recompletion_cc_cc',
            $elepath . '/course_completion/course_completion_crit_completions/course_completion_crit_compl'
        );
        $paths[] = new restore_path_element('recompletion_completion', $elepath . '/course_completion/completions/completion');
        $paths[] = new restore_path_element('recompletion_qa', $elepath . '/quizattempts/attempt');
        $paths[] = new restore_path_element('recompletion_qg', $elepath . '/quizgrades/grade');
        $paths[] = new restore_path_element('recompletion_sa', $elepath . '/scormattempts/scormattempt');
        $paths[] = new restore_path_element('recompletion_ssv', $elepath . '/scormtracks/sco_track');
        $paths[] = new restore_path_element('recompletion_cha', $elepath . '/choiceanswers/choiceanswer');
        $paths[] = new restore_path_element('recompletion_fbc', $elepath . '/feedbackcompleteds/feedbackcompleted');
        $paths[] = new restore_path_element('recompletion_fbv', $elepath . '/feedbackvalues/feedbackvalue');
        $paths[] = new restore_path_element('recompletion_afc', $elepath . '/assignfeedbackcomments/assignfeedbackcomment');
        $paths[] = new restore_path_element('recompletion_asc', $elepath . '/assignsubmissioncomments/assignsubmissioncomment');
        $paths[] = new restore_path_element('recompletion_hvp', $elepath . '/hvpattempts/hvpattempt');
        $paths[] = new restore_path_element('recompletion_h5p', $elepath . '/h5ps/h5p');
        $paths[] = new restore_path_element('recompletion_h5pr', $elepath . '/h5ps/h5p/h5presults/h5presult');
        $paths[] = new restore_path_element('recompletion_lessonattempt', $elepath . '/lessonattempts/lessonattempt');
        $paths[] = new restore_path_element('recompletion_lessongrade', $elepath . '/lessongrades/lessongrade');
        $paths[] = new restore_path_element('recompletion_lessontimer', $elepath . '/lessontimers/lessontimer');
        $paths[] = new restore_path_element('recompletion_lessonbrach', $elepath . '/lessonbraches/lessonbrach');
        $paths[] = new restore_path_element('recompletion_lessonoverride', $elepath . '/lessonoverrides/lessonoverride');
        $paths[] = new restore_path_element('recompletion_hpa', $elepath . '/hotpotattempts/hotpotattempt');
        $paths[] = new restore_path_element('recompletion_cert', $elepath . '/certificates/certificate');

        return $paths;
    }

    /**
     * Process local_recompletion table.
     * @param stdClass $data
     */
    public function process_recompletion($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        if ($data->name == 'recompletionemailenable') {
            // Old format of email setting.
            if (empty($data->value)) {
                // Old value stored as 0 - new one stored as empty string.
                $data->value = '';
            } else {
                $data->value = 'completed';
            }
            $data->name = 'recompletionnotify';
        }

        $DB->insert_record('local_recompletion_config', $data);
    }

    /**
     * Process local_recompletion_cc table.
     * @param stdClass $data
     */
    public function process_recompletion_cc($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_cc', $data);
    }

    /**
     * Process course_completion_crit_compl table.
     * @param stdClass $data
     */
    public function process_recompletion_cc_cc($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->criteriaid = $this->get_mappingid('course_completion_criteria', $data->criteriaid);

        $DB->insert_record('local_recompletion_cc_cc', $data);
    }

    /**
     * Process local_recompletion_cmc table.
     * @param stdClass $data
     */
    public function process_recompletion_completion($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_cmc', $data);
    }

    /**
     * Process local_recompletion_qa table.
     * @param stdClass $data
     */
    public function process_recompletion_qa($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_qa', $data);
    }

    /**
     * Process local_recompletion_qg table.
     * @param stdClass $data
     */
    public function process_recompletion_qg($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_qg', $data);
    }

    /**
     * Process local_recompletion_as table.
     * @param stdClass $data
     */
    public function process_recompletion_as($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_as', $data);
        $this->set_mapping('recompletion_as', $oldid, $newitemid);
        $this->add_related_files('local_recompletion', 'submission_files', 'recompletion_as', null, $oldid);
    }

    /**
     * Process local_recompletion_ag table.
     * @param stdClass $data
     */
    public function process_recompletion_ag($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_ag', $data);
        $this->set_mapping('recompletion_ag', $oldid, $newitemid);
        $this->add_related_files('local_recompletion', 'feedback_files', 'recompletion_ag', null, $oldid);
        $this->add_related_files('local_recompletion', 'download', 'recompletion_ag', null, $oldid);
        $this->add_related_files('local_recompletion', 'readonlypages', 'recompletion_ag', null, $oldid);
    }

    /**
     * Process local_recompletion_afc table.
     * @param stdClass $data
     */
    public function process_recompletion_afc($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->assignment = $this->get_mappingid('assign', $data->assignment);
        $data->grade = $this->get_mappingid('recompletion_ag', $data->grade);
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_afc', $data);
    }

    /**
     * Process local_recompletion_asc table.
     * @param stdClass $data
     */
    public function process_recompletion_asc($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->assignment = $this->get_mappingid('assign', $data->assignment);
        $data->submission = $this->get_mappingid('recompletion_as', $data->submission);
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_asc', $data);
    }

    /**
     * Process local_recompletion_sa table.
     * @param stdClass $data
     */
    public function process_recompletion_sa($data) {
        global $DB;

        $data = (object) $data;
        $data->courseid = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_sa', $data);
    }

    /**
     * Process local_recompletion_sst table.
     * @param stdClass $data
     */
    public function process_recompletion_ssv($data) {
        global $DB;

        $data = (object) $data;
        $data->courseid = $this->task->get_courseid();

        $DB->insert_record('local_recompletion_ssv', $data);
    }

    /**
     * Process local_recompletion_cha table.
     * @param stdClass $data
     */
    public function process_recompletion_cha($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_cha', $data);
    }

    /**
     * Process local_recompletion_fbc table.
     * @param stdClass $data
     */
    public function process_recompletion_fbc($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newid = $DB->insert_record('local_recompletion_fbc', $data);
        // The mapping is used to link the answers, and to find the rows added by this restore afterwards.
        $this->set_mapping('local_recompletion_fbc', $oldid, $newid);
    }

    /**
     * Process local_recompletion_fbv table.
     * @param stdClass $data
     */
    public function process_recompletion_fbv($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->completed = $this->get_mappingid('local_recompletion_fbc', $data->completed);
        if (empty($data->completed)) {
            // The archived response is not part of this backup.
            return;
        }
        $data->course = $this->task->get_courseid();

        $newid = $DB->insert_record('local_recompletion_fbv', $data);
        $this->set_mapping('local_recompletion_fbv', $oldid, $newid);
    }

    /**
     * Process local_recompletion_hvp table.
     * @param stdClass $data
     */
    public function process_recompletion_hvp($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->user_id = $this->get_mappingid('user', $data->user_id);

        $DB->insert_record('local_recompletion_hvp', $data);
    }

    /**
     * Process local_recompletion_h5p table.
     * @param stdClass $data
     */
    public function process_recompletion_h5p($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_h5p', $data);
        $this->set_mapping('recompletion_h5p', $oldid, $newitemid);
    }

    /**
     * Process local_recompletion_h5pr table.
     * @param stdClass $data
     */
    public function process_recompletion_h5pr($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->attemptid = $this->get_new_parentid('recompletion_h5p');
        $DB->insert_record('local_recompletion_h5pr', $data);
    }

    /**
     * Process local_recompletion_lessonattempt.
     * @param stdClass $data
     */
    public function process_recompletion_lessonattempt($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_la', $data);
        $this->set_mapping('recompletion_lessonattempt', $oldid, $newitemid);
    }

    /**
     * Process local_recompletion_lessongrade.
     * @param stdClass $data
     */
    public function process_recompletion_lessongrade($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_lg', $data);
        $this->set_mapping('recompletion_lessongrade', $oldid, $newitemid);
    }

    /**
     * Process local_recompletion_lessontimer.
     * @param stdClass $data
     */
    public function process_recompletion_lessontimer($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_lt', $data);
        $this->set_mapping('recompletion_lessontimer', $oldid, $newitemid);
    }

    /**
     * Process local_recompletion_lessonbrach.
     * @param stdClass $data
     */
    public function process_recompletion_lessonbrach($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_lb', $data);
        $this->set_mapping('recompletion_lessonbrach', $oldid, $newitemid);
    }

    /**
     * Process local_recompletion_lessonoverride.
     * @param stdClass $data
     */
    public function process_recompletion_lessonoverride($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $newitemid = $DB->insert_record('local_recompletion_lo', $data);
        $this->set_mapping('recompletion_lessonoverride', $oldid, $newitemid);
    }

    /**
     * Process local_recompletion_hpa table.
     * @param stdClass $data
     */
    public function process_recompletion_hpa($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_hpa', $data);
    }

    /**
     * Process local_recompletion_cert table.
     * @param stdClass $data
     */
    public function process_recompletion_cert($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->task->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);

        $DB->insert_record('local_recompletion_cert', $data);
    }

    /**
     * We call the after restore_course to update the coursemodule ids we didn't know when creating.
     */
    protected function after_restore_course() {
        global $DB;
        // Fix local_recompletion_cmc records.
        $rcm = $DB->get_recordset('local_recompletion_cmc', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->coursemoduleid = $this->get_mappingid('course_module', $rc->coursemoduleid);
            $DB->update_record('local_recompletion_cmc', $rc);
        }
        $rcm->close();

        // Fix SCORM tracks.
        $rcm = $DB->get_recordset('local_recompletion_sa', ['courseid' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->scormid = $this->get_mappingid('scorm', $rc->scormid);
            $DB->update_record('local_recompletion_sa', $rc);
        }
        $rcm->close();

        // Fix Quiz.
        $rcm = $DB->get_recordset('local_recompletion_qg', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->quiz = $this->get_mappingid('quiz', $rc->quiz);
            $DB->update_record('local_recompletion_qg', $rc);
        }
        $rcm->close();

        $rcm = $DB->get_recordset('local_recompletion_qa', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->quiz = $this->get_mappingid('quiz', $rc->quiz);
            $rc->uniqueid = $this->get_mappingid('question_usage', $rc->uniqueid);
            $DB->update_record('local_recompletion_qa', $rc);
        }
        $rcm->close();

        // Fix Choice answers.
        $rcm = $DB->get_recordset('local_recompletion_cha', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->choiceid = $this->get_mappingid('choice', $rc->choiceid);
            $DB->update_record('local_recompletion_cha', $rc);
        }
        $rcm->close();

        // Fix feedback responses, only the rows added by this restore. Archived rows that were already in the course
        // use ids of this site and must not be remapped.
        $restoreid = $this->get_restoreid();
        $fbcids = $DB->get_fieldset_select(
            'backup_ids_temp',
            'newitemid',
            'backupid = ? AND itemname = ?',
            [$restoreid, 'local_recompletion_fbc']
        );
        foreach ($fbcids as $fbcid) {
            $rc = $DB->get_record('local_recompletion_fbc', ['id' => $fbcid]);
            if ($rc) {
                $rc->feedback = $this->get_mappingid('feedback', $rc->feedback);
                $DB->update_record('local_recompletion_fbc', $rc);
            }
        }
        $fbvids = $DB->get_fieldset_select(
            'backup_ids_temp',
            'newitemid',
            'backupid = ? AND itemname = ?',
            [$restoreid, 'local_recompletion_fbv']
        );
        foreach ($fbvids as $fbvid) {
            $rc = $DB->get_record('local_recompletion_fbv', ['id' => $fbvid]);
            if ($rc) {
                $rc->item = $this->get_mappingid('feedback_item', $rc->item);
                $DB->update_record('local_recompletion_fbv', $rc);
            }
        }

        // Fix hvp attempts.
        $rcm = $DB->get_recordset('local_recompletion_hvp', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->hvp_id = $this->get_mappingid('hvp', $rc->hvp_id);
            $DB->update_record('local_recompletion_hvp', $rc);
        }
        $rcm->close();

        // Fix h5p attempts.
        $rcm = $DB->get_recordset('local_recompletion_h5p', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->h5pactivityid = $this->get_mappingid('h5pactivity', $rc->h5pactivityid);
            $rc->originalattemptid = 0; // Don't restore orginal attempt id.

            $DB->update_record('local_recompletion_h5p', $rc);
        }
        $rcm->close();

        // Fix lesson tables.
        $tables = ['local_recompletion_la', 'local_recompletion_lg', 'local_recompletion_lt',
            'local_recompletion_lb', 'local_recompletion_lo'];

        foreach ($tables as $table) {
            $rcm = $DB->get_recordset($table, ['course' => $this->task->get_courseid()]);
            foreach ($rcm as $rc) {
                $rc->lessonid = $this->get_mappingid('lesson', $rc->lessonid);
                $DB->update_record($table, $rc);
            }
            $rcm->close();
        }

        // Fix hotpot attempts.
        $rcm = $DB->get_recordset('local_recompletion_hpa', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->hotpotid = $this->get_mappingid('hotpot', $rc->hotpotid);
            $DB->update_record('local_recompletion_hpa', $rc);
        }
        $rcm->close();

        // Fix certificates.
        $rcm = $DB->get_recordset('local_recompletion_cert', ['course' => $this->task->get_courseid()]);
        foreach ($rcm as $rc) {
            $rc->certificateid = $this->get_mappingid('certificate', $rc->certificateid);
            $DB->update_record('local_recompletion_cert', $rc);
        }
        $rcm->close();
    }
}
