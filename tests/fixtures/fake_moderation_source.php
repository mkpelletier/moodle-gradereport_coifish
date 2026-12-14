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

namespace gradereport_coifish\fixtures;

use gradereport_coifish\moderation_source;
use moodle_url;

/**
 * A moderation source with made-up figures, so that the report can be tested without Teach Assist.
 *
 * @package    gradereport_coifish
 * @category   test
 * @copyright  2026 South African Theological Seminary (ict@sats.ac.za)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_moderation_source extends moderation_source {
    /** @var array[] The activities. */
    public array $activities = [['cmid' => 5, 'name' => 'Essay', 'marked' => 20]];

    /** @var array|null The figures of every activity. */
    public ?array $figures = null;

    /** @var int How many scripts could be evaluated. */
    public int $sample = 0;

    #[\Override]
    public function get_activities(): array {
        return $this->activities;
    }

    #[\Override]
    public function get_figures(int $cmid): ?array {
        return $this->figures;
    }

    #[\Override]
    public function describe_scripts(int $cmid, array $scripts): array {
        return array_map(fn(array $script): array => [
            'name' => 'Student ' . $script['studentid'],
            'groups' => ['Group A'],
            'evaluationurl' => $script['studentid'] % 2 ? new moodle_url('/evaluation.php') : null,
            'gradeurl' => new moodle_url('/grade.php'),
        ], $scripts);
    }

    #[\Override]
    public function count_sample(int $cmid): int {
        return $this->sample;
    }

    #[\Override]
    public function evaluate_sample(int $cmid): array {
        return ['status' => 'queued', 'count' => $this->sample];
    }
}
