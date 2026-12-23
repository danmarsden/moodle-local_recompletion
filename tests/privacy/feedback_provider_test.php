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

namespace local_recompletion\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\tests\provider_testcase;
use local_recompletion\plugins\mod_feedback;

/**
 * Privacy tests for the archived feedback responses.
 *
 * @package    local_recompletion
 * @copyright  2026 Enovation
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @covers \local_recompletion\privacy\provider
 */
final class feedback_provider_test extends provider_testcase {
    /**
     * Create a course where two users have an archived feedback response.
     *
     * @return array [course, user1, user2]
     */
    protected function create_archived_responses(): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/feedback/lib.php');

        $course = $this->getDataGenerator()->create_course();
        $feedback = $this->getDataGenerator()->create_module('feedback', ['course' => $course->id]);
        $item = $DB->insert_record('feedback_item', (object) [
            'feedback' => $feedback->id, 'template' => 0, 'name' => 'Question', 'label' => '', 'presentation' => '',
            'typ' => 'textfield', 'hasvalue' => 1, 'position' => 1, 'required' => 0, 'dependitem' => 0,
            'dependvalue' => '', 'options' => '',
        ]);
        $users = [];
        foreach (['one', 'two'] as $name) {
            $user = $this->getDataGenerator()->create_user();
            $completedid = $DB->insert_record('feedback_completed', (object) [
                'feedback' => $feedback->id, 'userid' => $user->id, 'timemodified' => time(), 'random_response' => 0,
                'anonymous_response' => FEEDBACK_ANONYMOUS_NO, 'courseid' => 0,
            ]);
            $DB->insert_record('feedback_value', (object) [
                'course_id' => 0, 'item' => $item, 'completed' => $completedid, 'tmp_completed' => 0,
                'value' => 'Answer ' . $name,
            ]);
            mod_feedback::delete_user_responses($user->id, $course->id, true);
            $users[] = $user;
        }
        return [$course, $users[0], $users[1]];
    }

    /**
     * The archive tables are described in the metadata.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('local_recompletion'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertContains('local_recompletion_fbc', $names);
        $this->assertContains('local_recompletion_fbv', $names);
    }

    /**
     * Contexts and users are found for the archived responses.
     */
    public function test_get_contexts_and_users(): void {
        $this->resetAfterTest();
        [$course, $user1] = $this->create_archived_responses();
        $context = \context_course::instance($course->id);

        $this->assertContainsEquals($context->id, provider::get_contexts_for_userid($user1->id)->get_contextids());

        $userlist = new userlist($context, 'local_recompletion');
        provider::get_users_in_context($userlist);
        $this->assertContainsEquals($user1->id, $userlist->get_userids());
    }

    /**
     * Deleting the data of one user keeps the data of the other user.
     */
    public function test_delete_data_for_user(): void {
        global $DB;

        $this->resetAfterTest();
        [$course, $user1, $user2] = $this->create_archived_responses();
        $context = \context_course::instance($course->id);

        provider::delete_data_for_user(new approved_contextlist($user1, 'local_recompletion', [$context->id]));

        $this->assertFalse($DB->record_exists('local_recompletion_fbc', ['userid' => $user1->id]));
        $this->assertTrue($DB->record_exists('local_recompletion_fbc', ['userid' => $user2->id]));
        $this->assertEquals(['Answer two'], array_values($DB->get_fieldset_select('local_recompletion_fbv', 'value', '1=1')));
    }

    /**
     * Deleting all the data in a context removes the archive.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;

        $this->resetAfterTest();
        [$course] = $this->create_archived_responses();

        provider::delete_data_for_all_users_in_context(\context_course::instance($course->id));

        $this->assertEquals(0, $DB->count_records('local_recompletion_fbc'));
        $this->assertEquals(0, $DB->count_records('local_recompletion_fbv'));
    }
}
