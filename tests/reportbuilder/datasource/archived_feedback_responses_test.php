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

namespace local_recompletion\reportbuilder\datasource;

use core_reportbuilder\tests\core_reportbuilder_testcase;
use local_recompletion\plugins\mod_feedback;

/**
 * Unit tests for the archived feedback responses datasource.
 *
 * @package    local_recompletion
 * @copyright  2026 Enovation
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \local_recompletion\reportbuilder\datasource\archived_feedback_responses
 * @covers \local_recompletion\reportbuilder\entities\feedback_responses
 */
final class archived_feedback_responses_test extends core_reportbuilder_testcase {
    /**
     * Set up.
     */
    public function setUp(): void {
        parent::setUp();
        global $CFG;
        require_once($CFG->dirroot . '/mod/feedback/lib.php');
    }

    /**
     * Create a feedback with one question, answered by a user, then reset (archive) the user responses.
     *
     * @param \stdClass $course
     * @param int $anonymous FEEDBACK_ANONYMOUS_YES or FEEDBACK_ANONYMOUS_NO
     * @param \stdClass $user
     * @param string $answer
     * @return \stdClass The feedback.
     */
    protected function create_archived_response(\stdClass $course, int $anonymous, \stdClass $user, string $answer): \stdClass {
        global $DB;

        $feedback = $this->getDataGenerator()->create_module('feedback', [
            'course' => $course->id,
            'anonymous' => $anonymous,
        ]);
        $itemid = $DB->insert_record('feedback_item', (object) [
            'feedback' => $feedback->id,
            'template' => 0,
            'name' => 'How was the course?',
            'label' => '',
            'presentation' => '',
            'typ' => 'textfield',
            'hasvalue' => 1,
            'position' => 1,
            'required' => 0,
            'dependitem' => 0,
            'dependvalue' => '',
            'options' => '',
        ]);
        $completedid = $DB->insert_record('feedback_completed', (object) [
            'feedback' => $feedback->id,
            'userid' => $user->id,
            'timemodified' => 1700000000,
            'random_response' => 0,
            'anonymous_response' => $anonymous,
            'courseid' => 0,
        ]);
        $DB->insert_record('feedback_value', (object) [
            'course_id' => 0,
            'item' => $itemid,
            'completed' => $completedid,
            'tmp_completed' => 0,
            'value' => $answer,
        ]);

        mod_feedback::delete_user_responses($user->id, $course->id, true);

        return $feedback;
    }

    /**
     * Test the default datasource, a named response shows the user and an anonymous one does not.
     */
    public function test_datasource_default(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(['fullname' => 'Recompletion course']);
        $named = $this->getDataGenerator()->create_user(['firstname' => 'Nora', 'lastname' => 'Named']);
        $anon = $this->getDataGenerator()->create_user(['firstname' => 'Anna', 'lastname' => 'Anonymous']);
        $this->create_archived_response($course, FEEDBACK_ANONYMOUS_NO, $named, 'Great');
        $this->create_archived_response($course, FEEDBACK_ANONYMOUS_YES, $anon, 'Fine');

        /** @var \core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report([
            'name' => 'Feedback archive',
            'source' => archived_feedback_responses::class,
            'default' => 1,
        ]);

        $content = array_map('array_values', $this->get_custom_report_content($report->get('id')));
        $this->assertCount(2, $content);

        $byanswer = [];
        foreach ($content as $row) {
            // Columns: user, course, feedback, question, answer, time submitted.
            $byanswer[$row[4]] = $row;
        }

        $this->assertEquals('Nora Named', $byanswer['Great'][0]);
        $this->assertStringContainsString('Recompletion course', $byanswer['Great'][1]);
        $this->assertEquals('How was the course?', $byanswer['Great'][3]);

        // The user of an anonymous response is not disclosed.
        $this->assertEquals('', $byanswer['Fine'][0]);
        $this->assertStringNotContainsString('Anna', implode(' ', $byanswer['Fine']));
    }

    /**
     * Stress test the datasource columns, aggregation and conditions.
     */
    public function test_datasource_stress(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $this->create_archived_response($course, FEEDBACK_ANONYMOUS_NO, $user, 'Great');

        $this->datasource_stress_test_columns(archived_feedback_responses::class);
        $this->datasource_stress_test_columns_aggregation(archived_feedback_responses::class);
        $this->datasource_stress_test_conditions(archived_feedback_responses::class, 'feedback_responses:answer');
    }

    /**
     * The report shows the question text as it was when the answer was archived.
     */
    public function test_datasource_question_snapshot(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $feedback = $this->create_archived_response($course, FEEDBACK_ANONYMOUS_NO, $user, 'Great');

        // Change the question after the answer was archived, then delete it.
        $item = $DB->get_record('feedback_item', ['feedback' => $feedback->id], '*', MUST_EXIST);
        $DB->set_field('feedback_item', 'name', 'A completely different question', ['id' => $item->id]);

        /** @var \core_reportbuilder_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_reportbuilder');
        $report = $generator->create_report([
            'name' => 'Feedback archive',
            'source' => archived_feedback_responses::class,
            'default' => 1,
        ]);

        $content = array_map('array_values', $this->get_custom_report_content($report->get('id')));
        $this->assertEquals('How was the course?', $content[0][3]);

        $DB->delete_records('feedback_item', ['id' => $item->id]);
        $content = array_map('array_values', $this->get_custom_report_content($report->get('id')));
        $this->assertEquals('How was the course?', $content[0][3]);
    }
}
