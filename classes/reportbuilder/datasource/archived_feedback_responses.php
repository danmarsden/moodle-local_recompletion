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

namespace local_recompletion\reportbuilder\datasource;

use core_course\reportbuilder\local\entities\course_category;
use core_reportbuilder\datasource;
use core_reportbuilder\local\entities\course;
use core_reportbuilder\local\entities\user;
use local_recompletion\reportbuilder\entities\feedback_responses;

/**
 * Feedback responses archive datasource.
 *
 * Each row is one archived answer. For anonymous feedbacks the user is not shown, to keep the responses anonymous.
 *
 * @package    local_recompletion
 * @copyright  2026 Enovation
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class archived_feedback_responses extends datasource {
    /**
     * Return user friendly name of the datasource
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('datasource:local_recompletion_fbv', 'local_recompletion');
    }

    /**
     * Initialise.
     */
    protected function initialise(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/feedback/lib.php');

        $responses = new feedback_responses();
        $valuesalias = $responses->get_table_alias('local_recompletion_fbv');
        $responsesalias = $responses->get_table_alias('local_recompletion_fbc');
        $this->add_entity($responses);

        $this->set_main_table('local_recompletion_fbv', $valuesalias);

        // Join the course entity.
        $courseentity = new course();
        $coursealias = $courseentity->get_table_alias('course');
        $coursejoin = "JOIN {course} {$coursealias} ON {$coursealias}.id = {$valuesalias}.course";
        $this->add_entity($courseentity->add_join($coursejoin));

        // Join the course category entity.
        $coursecatentity = new course_category();
        $categoriesalias  = $coursecatentity->get_table_alias('course_categories');
        $this->add_entity($coursecatentity
            ->add_join($coursejoin)
            ->add_join("JOIN {course_categories} {$categoriesalias} ON {$categoriesalias}.id = {$coursealias}.category"));

        // Join the user entity. The user is only joined for responses that are not anonymous.
        $userentity = new user();
        $useralias = $userentity->get_table_alias('user');
        $this->add_entity($userentity
            ->add_join($responses->get_response_join())
            ->add_join("LEFT JOIN {user} {$useralias} ON {$useralias}.id = {$responsesalias}.userid
                                 AND {$responsesalias}.anonymous_response = " . FEEDBACK_ANONYMOUS_NO));

        $this->add_all_from_entities();
    }

    /**
     * Return the columns that will be added to the report once is created
     *
     * @return string[]
     */
    public function get_default_columns(): array {
        return [
            'user:fullname',
            'course:coursefullnamewithlink',
            'feedback_responses:feedback',
            'feedback_responses:question',
            'feedback_responses:answer',
            'feedback_responses:timemodified',
        ];
    }

    /**
     * Return the filters that will be added to the report once is created
     *
     * @return string[]
     */
    public function get_default_filters(): array {
        return [
            'course:courseselector',
        ];
    }

    /**
     * Return the conditions that will be added to the report once is created
     *
     * @return string[]
     */
    public function get_default_conditions(): array {
        return [];
    }
}
