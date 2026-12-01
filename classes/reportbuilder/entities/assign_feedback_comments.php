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
use local_recompletion\local\reportformat;
use core_renderer;
use html_writer;
use lang_string;

/**
 * Report builder entity for archived assignment feedback comments.
 *
 * @package    local_recompletion
 * @copyright  2026 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_feedback_comments extends base {
    /**
     * Database tables that this entity uses.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [
            'local_recompletion_afc',
            'local_recompletion_ag',
        ];
    }

    /**
     * The default title for this entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('entity:local_recompletion_afc', 'local_recompletion');
    }

    /**
     * Initialise.
     *
     * @return \core_reportbuilder\local\entities\base
     */
    public function initialise(): base {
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
        $commentalias = $this->get_table_alias('local_recompletion_afc');
        $gradealias = $this->get_table_alias('local_recompletion_ag');

        $columns[] = (new column(
            'assignment',
            new lang_string('pluginname', 'assign'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_fields("{$gradealias}.assignment, {$gradealias}.course")
            ->set_is_sortable(true)
            ->add_callback(static function ($value, $row): string {
                global $PAGE;

                $assignmentid = (int) ($row->assignment ?? 0);
                $courseid = (int) ($row->course ?? 0);
                if (!$assignmentid || !$courseid) {
                    return (string) $assignmentid;
                }

                $renderer = new core_renderer($PAGE, RENDERER_TARGET_GENERAL);
                $modinfo = get_fast_modinfo($courseid);
                $instances = $modinfo->get_instances_of('assign');

                if (!empty($instances[$assignmentid])) {
                    $cm = $instances[$assignmentid];
                    $activityicon = $renderer->pix_icon(
                        'monologo',
                        get_string('pluginname', 'assign'),
                        $cm->modname,
                        ['class' => 'icon']
                    );

                    return $activityicon . html_writer::link($cm->url, format_string($cm->name), []);
                }

                return (string) $assignmentid;
            });

        $columns[] = (new column(
            'grade',
            new lang_string('assigngrade', 'local_recompletion'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_FLOAT)
            ->add_field("{$gradealias}.grade")
            ->set_is_sortable(true);

        $columns[] = (new column(
            'attemptnumber',
            new lang_string('assignattemptnumber', 'local_recompletion'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$gradealias}.attemptnumber")
            ->add_callback([reportformat::class, 'submission_attempt_number'])
            ->set_is_sortable(true);

        $columns[] = (new column(
            'mark',
            new lang_string('assignfeedbackcommentmark', 'local_recompletion'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$commentalias}.mark")
            ->set_is_sortable(true);

        $columns[] = (new column(
            'commenttext',
            new lang_string('assignfeedbackcommenttext', 'local_recompletion'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TEXT)
            ->add_field("{$commentalias}.commenttext")
            ->set_is_sortable(false);

        $columns[] = (new column(
            'commentformat',
            new lang_string('assignfeedbackcommentformat', 'local_recompletion'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$commentalias}.commentformat")
            ->set_is_sortable(true);

        return $columns;
    }
}
