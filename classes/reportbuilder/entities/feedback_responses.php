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

namespace local_recompletion\reportbuilder\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_renderer;
use html_writer;
use lang_string;

/**
 * Report builder entity for archived feedback responses, one row for each archived answer.
 *
 * @package    local_recompletion
 * @copyright  2026 Enovation
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feedback_responses extends base {
    /**
     * Database tables that this entity uses
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'local_recompletion_fbv',
            'local_recompletion_fbc',
        ];
    }

    /**
     * The default title for this entity
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('entity:local_recompletion_fbv', 'local_recompletion');
    }

    /**
     * Get the join to the archived response (local_recompletion_fbc) for the archived answers table.
     *
     * The answers are linked to the archived response by its id.
     *
     * Other entities of the datasource use this to join through the response, for example to find the user.
     *
     * @return string
     */
    public function get_response_join(): string {
        $values = $this->get_table_alias('local_recompletion_fbv');
        $responses = $this->get_table_alias('local_recompletion_fbc');

        return "JOIN {local_recompletion_fbc} {$responses}
                     ON {$responses}.id = {$values}.completed";
    }

    /**
     * Initialise.
     *
     * @return \core_reportbuilder\local\entities\base
     */
    public function initialise(): base {
        $this->add_join($this->get_response_join());

        foreach ($this->get_all_columns() as $column) {
            $this->add_column($column);
        }

        return $this;
    }

    /**
     * Returns list of available columns.
     *
     * @return column[]
     */
    protected function get_all_columns(): array {
        $values = $this->get_table_alias('local_recompletion_fbv');
        $responses = $this->get_table_alias('local_recompletion_fbc');

        // Feedback activity.
        $columns[] = (new column(
            'feedback',
            new lang_string('modulename', 'feedback'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_fields("{$responses}.feedback, {$values}.course")
            ->set_is_sortable(true)
            ->add_callback(static function ($value, $row): string {
                global $PAGE;

                if (empty($row->course)) {
                    // Aggregated values have no course.
                    return (string) $value;
                }
                $modinfo = get_fast_modinfo($row->course);
                $instances = $modinfo->get_instances_of('feedback');
                if (empty($instances[$row->feedback])) {
                    return (string) $row->feedback;
                }
                $cm = $instances[$row->feedback];
                $renderer = new core_renderer($PAGE, RENDERER_TARGET_GENERAL);
                $modulename = get_string('modulename', $cm->modname);
                $activityicon = $renderer->pix_icon('monologo', $modulename, $cm->modname, ['class' => 'icon']);

                return $activityicon . html_writer::link($cm->url, format_string($cm->name), []);
            });

        // Question.
        $columns[] = (new column(
            'question',
            new lang_string('question', 'feedback'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_fields("{$values}.itemname, {$values}.item")
            ->set_is_sortable(true, ["{$values}.item"])
            ->add_callback(static function ($value, $row): string {
                if ($value === null || $value === '') {
                    // The question did not exist any more when the answer was archived.
                    return get_string('questiondeleted', 'local_recompletion', $row->item);
                }
                // The question text as it was when the answer was archived.
                return format_string(strip_tags($value));
            });

        // Answer, as stored by the feedback activity. Choice questions store the selected option numbers.
        $columns[] = (new column(
            'answer',
            new lang_string('feedbackanswer', 'local_recompletion'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$values}.value")
            // The answer is a TEXT column, sorting on it is not supported by all databases.
            ->set_is_sortable(false)
            ->add_callback(static fn($value): string => s((string) $value));

        // Time the feedback was submitted.
        $columns[] = (new column(
            'timemodified',
            new lang_string('timemodified', 'local_recompletion'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("{$responses}.timemodified")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate']);

        return $columns;
    }
}
