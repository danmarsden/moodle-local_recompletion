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

namespace local_recompletion\local;

/**
 * Class reportformat
 *
 * @package    local_recompletion
 * @copyright  2026 Catalyst.NET Ltd
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reportformat {
    /**
     * Helper function to render assignment submission attempt numbers. They're
     * zero-indexed in the DB, but they're displayed to the user starting with
     * one.
     *
     * NOTE: Do NOT use this for quiz attempt numbers, though. Those start with
     * one in the DB.
     *
     * @param mixed $value
     * @return int|string
     */
    public static function submission_attempt_number($value) {
        if (is_numeric($value)) {
            return 1 + $value;
        } else {
            return '';
        }
    }
}
