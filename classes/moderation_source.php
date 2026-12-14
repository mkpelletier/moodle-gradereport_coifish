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

namespace gradereport_coifish;

/**
 * Where the moderation report gets its figures: the optional plugin Teach Assist (local_teachassist).
 *
 * Teach Assist reads the marking of an activity and compares it with its advisory evaluations of the same scripts.
 * Without it, or with a version this class does not know, for_course() returns null and the coordinator view has no
 * moderation section. The report itself does not depend on Teach Assist's code.
 *
 * @package    gradereport_coifish
 * @copyright  2026 South African Theological Seminary (ict@sats.ac.za)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moderation_source {
    /** @var string The class of Teach Assist that other plugins may use. */
    private const API = '\local_teachassist\moderation_api';

    /** @var int The version of it that this plugin was written for. */
    private const API_VERSION = 1;

    /**
     * Constructor.
     *
     * @param int $courseid The course.
     * @param int $userid The user looking at the report.
     */
    final public function __construct(
        /** @var int The course. */
        protected readonly int $courseid,
        /** @var int The user looking at the report. */
        protected readonly int $userid
    ) {
    }

    /**
     * The source for a course, when there is something to show this user.
     *
     * @param int $courseid The course.
     * @param int $userid The user looking at the report.
     * @return self|null Null when Teach Assist is not installed, not used in the course or not open to the user.
     */
    public static function for_course(int $courseid, int $userid): ?self {
        if (!class_exists(self::API) || constant(self::API . '::VERSION') !== self::API_VERSION) {
            return null;
        }
        return call_user_func([self::API, 'is_available'], $courseid, $userid) ? new self($courseid, $userid) : null;
    }

    /**
     * The activities marked with a rubric or marking guide.
     *
     * @return array[] cmid, name (formatted) and marked, the number of students marked.
     */
    public function get_activities(): array {
        return call_user_func([self::API, 'get_activities'], $this->courseid);
    }

    /**
     * The figures of one activity.
     *
     * @param int $cmid The activity.
     * @return array|null criteria, markers, marked, evaluated, allevaluated, scripts, anonymous and thresholds.
     */
    public function get_figures(int $cmid): ?array {
        return call_user_func([self::API, 'get_figures'], $this->courseid, $cmid);
    }

    /**
     * Who wrote some scripts, and where they can be opened.
     *
     * @param int $cmid The activity.
     * @param array[] $scripts Some of the scripts of get_figures().
     * @return array[] By the same keys: name, groups, evaluationurl (or null) and gradeurl.
     */
    public function describe_scripts(int $cmid, array $scripts): array {
        return call_user_func([self::API, 'describe_scripts'], $this->courseid, $cmid, $scripts, $this->userid);
    }

    /**
     * How many marked scripts could be evaluated now so that every marker can be compared.
     *
     * @param int $cmid The activity.
     * @return int
     */
    public function count_sample(int $cmid): int {
        return call_user_func([self::API, 'count_sample'], $this->courseid, $cmid);
    }

    /**
     * Queue evaluations of those scripts. They are made in the background and change no grade.
     *
     * @param int $cmid The activity.
     * @return array status (queued, off or overbudget) and count, how many were queued.
     */
    public function evaluate_sample(int $cmid): array {
        return call_user_func([self::API, 'evaluate_sample'], $this->courseid, $cmid, $this->userid);
    }
}
