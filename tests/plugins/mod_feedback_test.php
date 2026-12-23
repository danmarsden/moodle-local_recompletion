<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_recompletion\plugins;

/**
 * Tests for mod_feedback.
 *
 * @package    local_recompletion
 * @copyright  2026 Enovation
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \local_recompletion\plugins\mod_feedback
 */
final class mod_feedback_test extends \advanced_testcase {
    /**
     * Set up.
     */
    public function setUp(): void {
        parent::setUp();
        global $CFG;
        require_once($CFG->dirroot . '/local/recompletion/locallib.php');
        require_once($CFG->dirroot . '/mod/feedback/lib.php');
        $this->resetAfterTest();
    }

    /**
     * Create a feedback record.
     *
     * @param \stdClass $course
     * @return \stdClass
     */
    protected function create_feedback(\stdClass $course): \stdClass {
        global $DB;

        $feedback = (object) [
            'course' => $course->id,
            'name' => 'Course evaluation',
            'intro' => '',
            'introformat' => FORMAT_HTML,
            'page_after_submit' => '',
            'site_after_submit' => '',
            'timemodified' => time(),
            'completionsubmit' => 1,
        ];
        $feedback->id = $DB->insert_record('feedback', $feedback);
        return $feedback;
    }

    /**
     * Create a completed response with one value, and an unfinished response with one value.
     *
     * @param \stdClass $feedback
     * @param \stdClass $user
     * @return int Id of the completed response.
     */
    protected function create_response(\stdClass $feedback, \stdClass $user): int {
        global $DB;

        $item = $DB->get_record('feedback_item', ['feedback' => $feedback->id, 'position' => 1]);
        if (!$item) {
            $item = (object) [
                'feedback' => $feedback->id,
                'template' => 0,
                'name' => 'Question for ' . $feedback->id,
                'label' => '',
                'presentation' => '',
                'typ' => 'textfield',
                'hasvalue' => 1,
                'position' => 1,
                'required' => 0,
                'dependitem' => 0,
                'dependvalue' => '',
                'options' => '',
            ];
            $item->id = $DB->insert_record('feedback_item', $item);
        }
        $completedid = $DB->insert_record('feedback_completed', (object) [
            'feedback' => $feedback->id,
            'userid' => $user->id,
            'timemodified' => time(),
            'random_response' => 0,
            'anonymous_response' => 1,
            'courseid' => 0,
        ]);
        $DB->insert_record('feedback_value', (object) [
            'course_id' => 0,
            'item' => $item->id,
            'completed' => $completedid,
            'tmp_completed' => 0,
            'value' => 'Answer ' . $user->id,
        ]);
        $tmpid = $DB->insert_record('feedback_completedtmp', (object) [
            'feedback' => $feedback->id,
            'userid' => $user->id,
            'guestid' => '',
            'timemodified' => time(),
            'random_response' => 0,
            'anonymous_response' => 1,
            'courseid' => 0,
        ]);
        $DB->insert_record('feedback_valuetmp', (object) [
            'course_id' => 0,
            'item' => $item->id,
            'completed' => $tmpid,
            'tmp_completed' => 0,
            'value' => 'Draft ' . $user->id,
        ]);
        return $completedid;
    }

    /**
     * Delete with archive removes only the target user data and archives it.
     */
    public function test_reset_delete_with_archive(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->create_feedback($course);
        $target = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $targetcompletedid = $this->create_response($feedback, $target);
        $othercompletedid = $this->create_response($feedback, $other);

        $config = (object) ['feedback' => LOCAL_RECOMPLETION_DELETE, 'archivefeedback' => 1];
        mod_feedback::reset($target->id, $course, $config);

        $this->assertFalse($DB->record_exists('feedback_completed', ['userid' => $target->id]));
        $this->assertFalse($DB->record_exists('feedback_value', ['completed' => $targetcompletedid]));
        $this->assertFalse($DB->record_exists('feedback_completedtmp', ['userid' => $target->id]));
        $this->assertEquals(1, $DB->count_records('feedback_completedtmp'));
        $this->assertEquals(1, $DB->count_records('feedback_valuetmp'));

        // The other user is untouched.
        $this->assertTrue($DB->record_exists('feedback_completed', ['id' => $othercompletedid]));
        $this->assertTrue($DB->record_exists('feedback_value', ['completed' => $othercompletedid]));

        // The target user response is archived.
        $archived = $DB->get_record('local_recompletion_fbc', ['userid' => $target->id], '*', MUST_EXIST);
        $this->assertEquals($targetcompletedid, $archived->originalcompletedid);
        $this->assertEquals($feedback->id, $archived->feedback);
        $this->assertEquals($course->id, $archived->course);
        // The answers are linked to the archived response by its own id.
        $values = $DB->get_records('local_recompletion_fbv', ['completed' => $archived->id]);
        $this->assertCount(1, $values);
        $this->assertEquals('Answer ' . $target->id, reset($values)->value);
        $this->assertEquals($course->id, reset($values)->course);
        $this->assertEquals('Question for ' . $feedback->id, reset($values)->itemname);
        $this->assertEquals(0, $DB->count_records('local_recompletion_fbc', ['userid' => $other->id]));
    }

    /**
     * Delete without archive does not create archive records.
     */
    public function test_reset_delete_without_archive(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->create_feedback($course);
        $user = $this->getDataGenerator()->create_user();
        $this->create_response($feedback, $user);

        $config = (object) ['feedback' => LOCAL_RECOMPLETION_DELETE, 'archivefeedback' => 0];
        mod_feedback::reset($user->id, $course, $config);

        $this->assertEquals(0, $DB->count_records('feedback_completed'));
        $this->assertEquals(0, $DB->count_records('local_recompletion_fbc'));
        $this->assertEquals(0, $DB->count_records('local_recompletion_fbv'));
    }

    /**
     * Nothing happens when the setting is not delete.
     */
    public function test_reset_nothing(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->create_feedback($course);
        $user = $this->getDataGenerator()->create_user();
        $this->create_response($feedback, $user);

        mod_feedback::reset($user->id, $course, (object) ['feedback' => LOCAL_RECOMPLETION_NOTHING]);
        mod_feedback::reset($user->id, $course, (object) []);

        $this->assertEquals(1, $DB->count_records('feedback_completed'));
        $this->assertEquals(0, $DB->count_records('local_recompletion_fbc'));
    }

    /**
     * Responses in other courses are not removed.
     */
    public function test_reset_only_affects_given_course(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $othercourse = $this->getDataGenerator()->create_course();
        $feedback = $this->create_feedback($course);
        $otherfeedback = $this->create_feedback($othercourse);
        $user = $this->getDataGenerator()->create_user();
        $this->create_response($feedback, $user);
        $othercompletedid = $this->create_response($otherfeedback, $user);

        $config = (object) ['feedback' => LOCAL_RECOMPLETION_DELETE, 'archivefeedback' => 1];
        mod_feedback::reset($user->id, $course, $config);

        $this->assertEquals(1, $DB->count_records('feedback_completed'));
        $this->assertTrue($DB->record_exists('feedback_completed', ['id' => $othercompletedid]));
        $this->assertEquals(1, $DB->count_records('local_recompletion_fbc'));
    }

    /**
     * The delete helper can be limited to specific feedbacks and returns the number removed.
     */
    public function test_delete_user_responses_limited_to_feedback(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $feedback1 = $this->create_feedback($course);
        $feedback2 = $this->create_feedback($course);
        $user = $this->getDataGenerator()->create_user();
        $this->create_response($feedback1, $user);
        $completed2 = $this->create_response($feedback2, $user);

        $removed = mod_feedback::delete_user_responses($user->id, $course->id, true, [$feedback1->id]);

        $this->assertEquals(1, $removed);
        $this->assertFalse($DB->record_exists('feedback_completed', ['feedback' => $feedback1->id]));
        $this->assertTrue($DB->record_exists('feedback_completed', ['id' => $completed2]));
        $this->assertEquals(1, $DB->count_records('local_recompletion_fbc', ['feedback' => $feedback1->id]));
    }

    /**
     * Create a course with a feedback activity that requires submission for completion, and an enrolled user
     * who has submitted it.
     *
     * @return array [course, feedback module, user]
     */
    protected function create_completed_feedback(): array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $feedback = $this->getDataGenerator()->create_module('feedback', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmit' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $this->create_response($feedback, $user);

        $cm = get_coursemodule_from_instance('feedback', $feedback->id, $course->id, false, MUST_EXIST);
        $completion = new \completion_info($course);
        $completion->update_state($cm, COMPLETION_UNKNOWN, $user->id);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);

        return [$course, $cm, $user];
    }

    /**
     * Run a recompletion reset for a user.
     *
     * @param \stdClass $course
     * @param \stdClass $user
     * @param int $feedbackaction
     */
    protected function reset_user(\stdClass $course, \stdClass $user, int $feedbackaction): void {
        $config = (object) [
            'recompletiontype' => 'period',
            'deletegradedata' => 0,
            'archivecompletiondata' => 0,
            'feedback' => $feedbackaction,
            'archivefeedback' => 1,
        ];
        $task = new \local_recompletion\task\check_recompletion();
        $errors = $task->reset_user($user->id, $course, $config);
        $this->assertEmpty($errors);
    }

    /**
     * When responses are kept, the activity must not be left as not done with the rule met.
     */
    public function test_reset_keeping_responses_keeps_activity_completed(): void {
        global $DB;

        [$course, $cm, $user] = $this->create_completed_feedback();

        $this->reset_user($course, $user, LOCAL_RECOMPLETION_NOTHING);

        $completion = new \completion_info($course);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);
        $this->assertEquals(1, $DB->count_records('feedback_completed', ['userid' => $user->id]));
    }

    /**
     * When responses are deleted, the activity is not done and the user can submit again.
     */
    public function test_reset_deleting_responses_makes_activity_incomplete(): void {
        global $DB;

        [$course, $cm, $user] = $this->create_completed_feedback();

        $this->reset_user($course, $user, LOCAL_RECOMPLETION_DELETE);

        $completion = new \completion_info($course);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);
        $this->assertEquals(0, $DB->count_records('feedback_completed', ['userid' => $user->id]));
        $this->assertEquals(1, $DB->count_records('local_recompletion_fbc', ['userid' => $user->id]));
    }

    /**
     * Archived answers are linked by the archive id, so ids of live responses cannot mix up answers.
     */
    public function test_archive_links_answers_by_archive_id(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->create_feedback($course);
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();

        // Make the live ids differ from the archive ids, and make an archive id equal to a later live id.
        $DB->insert_record('local_recompletion_fbc', (object) [
            'originalcompletedid' => 999,
            'feedback' => $feedback->id,
            'userid' => $user1->id,
            'timemodified' => time(),
            'course' => $course->id,
        ]);
        $completed1 = $this->create_response($feedback, $user1);
        $completed2 = $this->create_response($feedback, $user2);

        mod_feedback::delete_user_responses($user1->id, $course->id, true);
        mod_feedback::delete_user_responses($user2->id, $course->id, true);

        foreach ([[$user1, $completed1], [$user2, $completed2]] as [$user, $completedid]) {
            $archived = $DB->get_record('local_recompletion_fbc', [
                'userid' => $user->id,
                'originalcompletedid' => $completedid,
            ], '*', MUST_EXIST);
            $values = $DB->get_records('local_recompletion_fbv', ['completed' => $archived->id]);
            $this->assertCount(1, $values);
            $this->assertEquals('Answer ' . $user->id, reset($values)->value);
        }
    }

    /**
     * Only responses submitted before the given time are removed.
     */
    public function test_delete_user_responses_submitted_before(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->create_feedback($course);
        $user = $this->getDataGenerator()->create_user();
        $old = $this->create_response($feedback, $user);
        $new = $this->create_response($feedback, $user);
        $DB->set_field('feedback_completed', 'timemodified', 1000, ['id' => $old]);
        $DB->set_field('feedback_completed', 'timemodified', 3000, ['id' => $new]);

        $removed = mod_feedback::delete_user_responses($user->id, $course->id, true, [], 2000);

        $this->assertEquals(1, $removed);
        $this->assertFalse($DB->record_exists('feedback_completed', ['id' => $old]));
        $this->assertTrue($DB->record_exists('feedback_completed', ['id' => $new]));
        $this->assertTrue($DB->record_exists('feedback_value', ['completed' => $new]));
    }

    /**
     * A reset must not fail for a manually tracked feedback, Moodle cannot recalculate those.
     */
    public function test_reset_with_manual_completion_tracking(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $feedback = $this->getDataGenerator()->create_module('feedback', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_MANUAL,
            'completionsubmit' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $this->create_response($feedback, $user);

        $this->reset_user($course, $user, LOCAL_RECOMPLETION_NOTHING);

        $this->assertEquals(1, $DB->count_records('feedback_completed', ['userid' => $user->id]));
    }
}
