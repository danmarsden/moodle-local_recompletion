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

use core_reportbuilder\datasource;
use core_reportbuilder\local\entities\course;
use core_reportbuilder\local\entities\user;
use local_recompletion\reportbuilder\entities\assign_feedback_comments as assign_feedback_comments_entity;

/**
 * Archived assignment feedback comments datasource.
 *
 * @package    local_recompletion
 * @copyright  2026 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class archived_assign_feedback_comments extends datasource {
    /**
     * Return user friendly name of the datasource.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('datasource:local_recompletion_afc', 'local_recompletion');
    }

    /**
     * Initialise.
     */
    protected function initialise(): void {
        $comments = new assign_feedback_comments_entity();
        $commentsalias = $comments->get_table_alias('local_recompletion_afc');
        $gradesalias = $comments->get_table_alias('local_recompletion_ag');
        $coursegradesalias = 'afc_grade_course';
        $this->set_main_table('local_recompletion_afc', $commentsalias);
        $this->add_entity($comments
            ->add_join(
                "LEFT JOIN {local_recompletion_ag} {$gradesalias} ON "
                . "{$gradesalias}.id = {$commentsalias}.grade"
            ));

        $courseentity = new course();
        $coursealias = $courseentity->get_table_alias('course');
        $this->add_entity($courseentity
            ->add_join(
                "LEFT JOIN {local_recompletion_ag} {$coursegradesalias} ON "
                . "{$coursegradesalias}.id = {$commentsalias}.grade"
            )
            ->add_join(
                "JOIN {course} {$coursealias} ON "
                . "{$coursealias}.id = {$coursegradesalias}.course"
            ));

        $graderentity = (new user())
            ->set_entity_title(new \lang_string('grader', 'local_recompletion'))
            ->set_entity_name('grader');
        $graderalias = $graderentity->get_table_alias('user');
        $this->add_entity($graderentity
            ->add_join("JOIN {user} {$graderalias} ON {$graderalias}.id = {$commentsalias}.userid"));

        $learnerentity = (new user())
            ->set_entity_title(new \lang_string('learner', 'local_recompletion'))
            ->add_joins($comments->get_joins());
        $learneralias = $learnerentity->get_table_alias('user');
        $learnerentity->add_join("JOIN {user} {$learneralias} ON {$learneralias}.id = {$gradesalias}.userid");
        $this->add_entity($learnerentity);

        $this->add_all_from_entities();
    }

    /**
     * Return the columns that will be added to the report upon creation.
     *
     * @return string[]
     */
    public function get_default_columns(): array {
        return [
            'user:fullnamewithlink',
            'course:coursefullnamewithlink',
            'assign_feedback_comments:assignment',
            'assign_feedback_comments:grade',
            'assign_feedback_comments:attemptnumber',
            'assign_feedback_comments:mark',
            'assign_feedback_comments:commenttext',
        ];
    }

    /**
     * Return the filters that will be added to the report upon creation.
     *
     * @return string[]
     */
    public function get_default_filters(): array {
        return [
            'course:courseselector',
        ];
    }

    /**
     * Return the conditions that will be added to the report upon creation.
     *
     * @return string[]
     */
    public function get_default_conditions(): array {
        return [];
    }
}
