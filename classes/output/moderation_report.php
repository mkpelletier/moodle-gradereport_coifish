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

namespace gradereport_coifish\output;

use core_text;
use gradereport_coifish\moderation_source;
use moodle_url;
use renderable;
use renderer_base;
use templatable;

/**
 * The moderation section of the coordinator view: how the markers of one activity compare.
 *
 * The report is divided into four spaces, shown one at a time so that no page is long. Each answers one question:
 * - overview: how consistent is the marking, and what should I do next?
 * - markers: where does this marker differ, and on which scripts?
 * - criteria: which criteria do markers read differently?
 * - scripts: which scripts need a second look?
 *
 * Each marker is compared with advisory evaluations of the same scripts. A difference is a reason to look again, never
 * a sign that a mark is wrong, so markers stay in name order and are not ranked. Nothing here changes a grade.
 *
 * @package    gradereport_coifish
 * @copyright  2026 South African Theological Seminary (ict@sats.ac.za)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moderation_report implements renderable, templatable {
    /** @var string[] The spaces, in order. */
    public const SPACES = ['overview', 'markers', 'criteria', 'scripts'];

    /** @var int Scripts on a page: as many as fit without scrolling. */
    public const PER_PAGE = 8;

    /** @var int Scripts of a marker listed with that marker. */
    private const PER_MARKER = 2;

    /** @var float Points at either end of the scale of a marker's difference. */
    private const SCALE = 25.0;

    /** @var int Deepest shade of a grid cell, in percent. */
    private const SHADE = 45;

    /** @var float Levels apart, on average, at which a grid cell has its deepest shade. */
    private const SHADE_LEVELS = 2.0;

    /** @var int Markers from which the grid is set in a smaller type. */
    private const DENSE = 7;

    /** @var int Characters of level descriptions that still fit under the table; longer ones go in a pop-up. */
    private const LEVEL_TEXT = 160;

    /** @var array[] The activities to choose from. */
    protected array $activities;

    /** @var int The activity shown, or 0. */
    protected int $cmid = 0;

    /** @var array|null The figures of the activity shown. */
    protected ?array $figures = null;

    /** @var string[] Names of the markers by id, in name order. */
    protected array $names = [];

    /**
     * Constructor.
     *
     * @param moderation_source $source Where the figures come from.
     * @param int $courseid The course.
     * @param int $cmid The activity asked for, or 0 for the first one with marking.
     * @param string $space One of SPACES; anything else shows the overview.
     * @param int $markerid The marker asked for, or 0.
     * @param string $criterionid The criterion asked for, or ''.
     * @param int $page The page of scripts, from 0.
     */
    public function __construct(
        /** @var moderation_source Where the figures come from. */
        protected readonly moderation_source $source,
        /** @var int The course. */
        protected readonly int $courseid,
        int $cmid = 0,
        /** @var string The space shown. */
        protected string $space = 'overview',
        /** @var int The marker asked for, or 0. */
        protected int $markerid = 0,
        /** @var string The criterion asked for, or ''. */
        protected string $criterionid = '',
        /** @var int The page of scripts, from 0. */
        protected int $page = 0
    ) {
        $this->activities = $source->get_activities();
        $marked = array_filter($this->activities, fn(array $activity): bool => $activity['marked'] > 0);
        if (in_array($cmid, array_column($this->activities, 'cmid'), true)) {
            $this->cmid = $cmid;
        } else if ($this->activities) {
            $this->cmid = (int) ($marked ? reset($marked) : reset($this->activities))['cmid'];
        }
        if (!in_array($space, self::SPACES, true)) {
            $this->space = 'overview';
        }
    }

    /**
     * The activity shown.
     *
     * @return int Its course module id, or 0 when the course has none to show.
     */
    public function get_cmid(): int {
        return $this->cmid;
    }

    /**
     * The address of a part of the report.
     *
     * @param array $params space, marker, criterion and page, as needed.
     * @param bool $anchor Whether to go straight to the report.
     * @return moodle_url
     */
    public function url(array $params = [], bool $anchor = true): moodle_url {
        return new moodle_url('/grade/report/coifish/index.php', [
            'id' => $this->courseid,
            'view' => 'coordinator',
            'section' => 'moderation',
        ] + ($this->cmid ? ['cmid' => $this->cmid] : []) + $params, $anchor ? 'coifish-mod' : null);
    }

    /**
     * Export data for the mustache template.
     *
     * @param renderer_base $output The renderer.
     * @return array Template data.
     */
    public function export_for_template(renderer_base $output): array {
        $data = [
            'actionurl' => (new moodle_url('/grade/report/coifish/index.php'))->out(false),
            'courseid' => $this->courseid,
            'cmid' => $this->cmid,
            'space' => $this->space,
            'hasactivities' => !empty($this->activities),
            'hasmarking' => false,
            'activities' => array_map(fn(array $activity): array => [
                'cmid' => $activity['cmid'],
                'label' => $this->str('activity_option', $activity),
                'selected' => $activity['cmid'] === $this->cmid,
            ], $this->activities),
        ];
        $this->figures = $this->cmid ? $this->source->get_figures($this->cmid) : null;
        if (!$this->figures || !$this->figures['marked']) {
            return $data;
        }
        $this->names = $this->marker_names(array_keys($this->figures['markers']));
        $data['hasmarking'] = true;
        $data['spaces'] = $this->export_spaces();
        $data['help'] = $this->export_help();
        $single = $this->space === 'criteria' && $this->current_criterion() !== null;
        $data['question'] = $this->export_question($single);
        $data['levelhelp'] = false;
        $data['sample'] = false;
        switch ($this->space) {
            case 'markers':
                $data['markers'] = $this->export_markers();
                break;
            case 'criteria':
                if ($single) {
                    $data['criterion'] = $this->export_criterion($this->current_criterion());
                    $data['levelhelp'] = $data['criterion']['longlevels'] ? ['levels' => $data['criterion']['levels']] : false;
                } else {
                    $data['criteria'] = $this->export_criteria();
                }
                break;
            case 'scripts':
                $data['scripts'] = $this->export_scripts();
                break;
            default:
                $data['overview'] = $this->export_overview();
                $data['sample'] = $data['overview']['sample'];
        }
        return $data;
    }

    /**
     * A string of this report.
     *
     * @param string $key Its name without the prefix.
     * @param mixed $a What to put in it.
     * @return string
     */
    private function str(string $key, $a = null): string {
        return get_string('moderation_' . $key, 'gradereport_coifish', is_array($a) ? (object) $a : $a);
    }

    /**
     * A string that has a form for one and a form for any other number.
     *
     * @param string $key Its name without the prefix; the form for one has _one after it.
     * @param int $count The number, which is also what is put in the string unless $a is given.
     * @param mixed $a What to put in it.
     * @return string
     */
    private function plural(string $key, int $count, $a = null): string {
        return $this->str($count === 1 ? $key . '_one' : $key, $a ?? $count);
    }

    /**
     * The four spaces, as tabs.
     *
     * @return array[] url, label, long (the rest of the label, left out on a phone), count, hascount and current.
     */
    private function export_spaces(): array {
        $counts = [
            'markers' => count($this->names),
            'criteria' => count($this->figures['criteria']),
            'scripts' => count($this->figures['scripts']),
        ];
        return array_map(fn(string $space): array => [
            'url' => $this->url(['space' => $space])->out(false),
            'label' => $this->str($space === 'markers' && count($this->names) === 1 ? 'space_markers_one' : "space_$space"),
            'long' => $space === 'scripts' ? $this->str('space_scripts_long') : '',
            'hascount' => isset($counts[$space]),
            'count' => $counts[$space] ?? 0,
            'current' => $space === $this->space,
        ], self::SPACES);
    }

    /**
     * The question the space answers.
     *
     * @param bool $single Whether one criterion is shown.
     * @return string
     */
    private function export_question(bool $single): string {
        $key = 'question_' . ($single ? 'criterion' : $this->space);
        if (!$this->figures['evaluated'] && in_array($this->space, ['markers', 'criteria'], true)) {
            $key .= '_noeval';
        }
        return $this->str($key);
    }

    /**
     * What "How to read this" explains.
     *
     * @return array[] term and text.
     */
    private function export_help(): array {
        $limits = $this->figures['thresholds'];
        $a = [
            'minpairs' => $limits['minpairs'],
            'points' => (int) $limits['differpoints'],
            'spread' => (int) $limits['unevenspread'],
            'levels' => format_float($limits['differlevels'], 1),
            'share' => (int) round(100 * $limits['differshare']),
            'scriptpoints' => (int) $limits['scriptpoints'],
            'scriptlevels' => $limits['scriptlevels'],
            'scriptshare' => (int) round(100 * $limits['scriptshare']),
        ];
        return array_map(fn(string $topic): array => [
            'term' => $this->str("help_$topic"),
            'text' => $this->str("help_{$topic}_desc", $a),
        ], ['yardstick', 'marker', 'criterion', 'script', 'signs']);
    }

    // Overview.

    /**
     * The overview: which markers differ, and what to do next.
     *
     * @return array
     */
    private function export_overview(): array {
        $total = count($this->names);
        $differ = [];
        $fine = [];
        $few = [];
        foreach ($this->names as $id => $name) {
            $marker = $this->figures['markers'][$id];
            if ($this->differs($id)) {
                $says = [];
                if ($marker['differs']) {
                    $says[] = $this->str(
                        $marker['offset'] > 0 ? 'points_higher' : 'points_lower',
                        $this->points($marker['offset'])
                    );
                }
                if ($marker['uneven']) {
                    $says[] = $this->str('uneven');
                }
                $differ[] = [
                    'name' => $name,
                    'url' => $this->url(['space' => 'markers', 'marker' => $id])->out(false),
                    'plot' => $this->plot($id),
                    'text' => implode(', ', $says),
                ];
            } else if ($marker['offset'] === null) {
                $few[] = $name;
            } else {
                $fine[] = $name;
            }
        }
        $compared = $total - count($few);
        $limits = $this->figures['thresholds'];
        $data = [
            'compared' => $compared > 0,
            'markers' => $differ,
            'hasdiffer' => !empty($differ),
            'notes' => [],
        ];
        if (!$compared) {
            $data['heading'] = $this->str('overview_notyet');
            if ($this->figures['evaluated']) {
                $data['text'] = $this->str('overview_toofew', $limits['minpairs']);
            } else if ($this->figures['allevaluated']) {
                $data['text'] = $this->str('overview_unmarked', $limits['minpairs']);
            } else {
                $data['text'] = $this->str('overview_noeval');
            }
        } else if ($total === 1) {
            $data['heading'] = $this->str($differ ? 'overview_only_differs' : 'overview_only_fine');
        } else if ($differ) {
            $data['heading'] = $this->plural('overview_differ', count($differ), ['n' => count($differ), 'total' => $total]);
        } else {
            $data['heading'] = $this->str('overview_fine');
        }
        if ($compared) {
            $data['text'] = $differ
                ? $this->str($total === 1 ? 'overview_differ_desc_one' : 'overview_differ_desc')
                : $this->str('overview_fine_desc', (int) $limits['differpoints']);
            if ($differ && $fine) {
                $data['notes'][] = [
                    'term' => $this->str('overview_within', (int) $limits['differpoints']),
                    'names' => implode(', ', $fine),
                ];
            }
            if ($few) {
                $data['notes'][] = ['term' => $this->str('overview_few'), 'names' => implode(', ', $few)];
            }
        }
        $data['coverage'] = $this->plural('coverage', $this->figures['evaluated'], [
            'evaluated' => $this->figures['evaluated'],
            'marked' => $this->figures['marked'],
        ]);
        return $data + $this->export_next(!empty($differ) && $total > 1);
    }

    /**
     * What to do next: scripts to check, and marked scripts to evaluate.
     *
     * @param bool $ordered Whether the scripts of the markers who differ come first.
     * @return array tocheck, sample and nothing.
     */
    private function export_next(bool $ordered): array {
        $scripts = count($this->figures['scripts']);
        $sample = $this->source->count_sample($this->cmid);
        $evaluated = $this->figures['evaluated'] > 0;
        $permarker = $this->figures['thresholds']['samplepermarker'];
        return [
            'tocheck' => $scripts ? [
                'heading' => $this->plural('next_check', $scripts),
                'text' => $this->str($scripts === 1 ? 'next_check_desc_one' : 'next_check_desc')
                    . ($ordered ? ' ' . $this->str('next_check_order') : ''),
                'url' => $this->url(['space' => 'scripts'])->out(false),
            ] : false,
            'sample' => $sample ? [
                'main' => !$evaluated,
                'heading' => $this->str($evaluated ? 'next_more' : 'next_sample'),
                'text' => $this->str($evaluated ? 'next_more_desc' : 'next_sample_desc', $permarker),
                'button' => $this->plural($evaluated ? 'next_more_button' : 'next_sample_button', $sample),
                'explain' => $this->str('sample_explain', $permarker),
                'confirm' => $this->plural('sample_confirm', $sample),
                'sesskey' => sesskey(),
            ] : false,
            'nothing' => !$scripts && !$sample
                ? $this->str($evaluated ? 'next_nothing_desc' : 'next_noeval_desc')
                : false,
        ];
    }

    // Markers.

    /**
     * The markers: a list in name order, and one of them in full.
     *
     * @return array
     */
    private function export_markers(): array {
        $id = $this->current_marker();
        $marker = $this->figures['markers'][$id];
        $criteria = $this->figures['criteria'];
        $limits = $this->figures['thresholds'];
        $list = [];
        foreach ($this->names as $otherid => $name) {
            $other = $this->figures['markers'][$otherid];
            $n = $this->count_criteria($otherid);
            $short = $this->short_offset($other['offset']);
            $list[] = [
                'id' => $otherid,
                'url' => $this->url(['space' => 'markers', 'marker' => $otherid])->out(false),
                'name' => $name,
                'current' => $otherid === $id,
                'differs' => $this->differs($otherid),
                'offset' => $short,
                'few' => $other['offset'] === null,
                'plot' => $this->plot($otherid),
                'criteria' => match (true) {
                    $n === 0 => '',
                    $n > 1 && $n === count($criteria) => $this->str('marker_every'),
                    default => $this->plural('marker_criteria', $n),
                },
                'option' => ($this->differs($otherid) ? '≠ ' : '') . $name . ($other['offset'] === null ? '' : ': ' . $short),
            ];
        }
        $data = [
            'list' => $list,
            'solo' => count($list) === 1,
            'name' => $this->names[$id],
            'differs' => $this->differs($id),
            'few' => $marker['offset'] === null,
            'marked' => $marker['marked'],
            'mean' => self::percent($marker['mean']),
            'verdict' => $this->verdict($marker),
            'scalelower' => $this->str('scale_lower', (int) self::SCALE),
            'scalehigher' => $this->str('scale_higher', (int) self::SCALE),
            'plot' => $this->plot($id, true),
            'band' => '',
            'pairs' => '',
            'hascriteria' => false,
            'hasevaluations' => $this->figures['evaluated'] > 0,
        ];
        if ($marker['offset'] !== null) {
            $data['pairs'] = $this->str('marker_pairs', [
                'n' => $marker['pairs'],
                'mark' => self::percent($marker['markmean']),
                'evaluation' => self::percent($marker['evalmean']),
            ]);
            if ($marker['uneven']) {
                $data['band'] = $this->str('marker_band', [
                    'low' => $this->points_from($marker['low']),
                    'high' => $this->points_from($marker['high']),
                ]);
            }
            $n = $this->count_criteria($id);
            $data['hascriteria'] = true;
            $data['criteriaheading'] = $n
                ? $this->plural('marker_differs_on', count($criteria), ['n' => $n, 'total' => count($criteria)])
                : $this->str('marker_differs_none');
            $haslevels = array_map(fn(array $criterion): bool => !empty($criterion['levels']), $criteria);
            $data['criteriaunit'] = $this->str(match (true) {
                !in_array(false, $haslevels, true) => 'unit_average_levels',
                !in_array(true, $haslevels, true) => 'unit_average_points',
                default => 'unit_average_both',
            });
            $data['criteria'] = [];
            foreach ($criteria as $criterionid => $criterion) {
                $data['criteria'][] = [
                    'url' => $this->criterion_url((string) $criterionid),
                    'name' => $criterion['name'],
                    'cell' => $this->criterion_cell($criterion, $id),
                ];
            }
        }
        $scripts = array_values(array_filter($this->figures['scripts'], fn(array $script): bool => $script['raterid'] === $id));
        $count = count($scripts);
        $data['scriptsheading'] = $count ? $this->plural('marker_scripts', $count) : $this->str('marker_scripts_none');
        $data['hasscripts'] = $count > 0;
        $data['allurl'] = $count > self::PER_MARKER
            ? $this->url(['space' => 'scripts', 'marker' => $id])->out(false)
            : '';
        $data['alllabel'] = $this->str('marker_scripts_all', $count);
        $data['table'] = $this->export_table(array_slice($scripts, 0, self::PER_MARKER), false);
        $data['fewtext'] = $marker['offset'] === null
            ? $this->plural('marker_few', $marker['pairs'], [
                'pairs' => $marker['pairs'],
                'marked' => $marker['marked'],
                'min' => $limits['minpairs'],
            ])
            : '';
        return $data;
    }

    /**
     * A marker's difference from the evaluations in a sentence.
     *
     * @param array $marker The marker's figures.
     * @return string '' when there are too few scripts to compare.
     */
    private function verdict(array $marker): string {
        if ($marker['offset'] === null) {
            return '';
        }
        $rounded = (int) round($marker['offset']);
        if ($rounded === 0) {
            $text = $this->str('verdict_level');
        } else {
            $text = $this->str($rounded > 0 ? 'verdict_above' : 'verdict_below', $this->points($marker['offset']));
        }
        return $marker['uneven'] ? $this->str('verdict_uneven', $text) : $text;
    }

    // Criteria.

    /**
     * The grid: every criterion against every marker.
     *
     * @return array
     */
    private function export_criteria(): array {
        $markers = $this->figures['markers'];
        $compared = array_filter($markers, fn(array $marker): bool => $marker['offset'] !== null);
        $criteria = $this->figures['criteria'];
        if (!$compared) {
            return ['compared' => false, 'choose' => $this->str('criteria_choose_desc', $this->figures['thresholds']['minpairs'])]
                + ['links' => array_map(fn($id): array => [
                    'url' => $this->criterion_url((string) $id),
                    'name' => $criteria[$id]['name'],
                ], array_keys($criteria))];
        }
        $total = count($this->names);
        $count = fn(int $n): array => [
            'differs' => $n > 0,
            'count' => $n ? $this->str('n_of', ['n' => $n, 'total' => $total]) : $this->str('none'),
        ];
        $rows = [];
        foreach ($criteria as $id => $criterion) {
            $cells = array_map(fn(int $raterid): array => $this->criterion_cell($criterion, $raterid), array_keys($this->names));
            $rows[] = [
                'url' => $this->criterion_url((string) $id),
                'name' => $criterion['name'],
                'unit' => $criterion['levels'] ? '' : $this->str('unit_outof', self::number($criterion['max'])),
                'cells' => $cells,
            ] + $count(count(array_filter(array_column($cells, 'differs'))));
        }
        $limits = $this->figures['thresholds'];
        $cells = array_map(
            fn(int $raterid): array => $this->cell(
                $markers[$raterid]['offset'],
                'points',
                self::SCALE,
                $limits['differpoints'],
                0,
                $markers[$raterid]['uneven']
            ),
            array_keys($this->names)
        );
        return [
            'compared' => true,
            'markers' => array_map(fn(string $name): array => ['name' => $name], array_values($this->names)),
            'rows' => $rows,
            'overall' => ['cells' => $cells] + $count(count(array_filter(array_column($cells, 'differs')))),
            'many' => $total > 2,
            'dense' => $total >= self::DENSE,
            'keyunit' => $this->str(array_filter($criteria, fn(array $criterion): bool => !$criterion['levels'])
                ? 'key_unit_both'
                : 'key_unit'),
            'keyuneven' => array_filter($markers, fn(array $marker): bool => $marker['uneven'] && !$marker['differs'])
                ? $this->str('key_uneven')
                : '',
            'keyfew' => count($compared) < $total ? $this->str('key_few', $limits['minpairs']) : '',
        ];
    }

    /**
     * One criterion: what each marker gave, and what the evaluations gave.
     *
     * @param string $id The criterion.
     * @return array
     */
    private function export_criterion(string $id): array {
        $criterion = $this->figures['criteria'][$id];
        $compared = (bool) array_filter(
            $this->figures['markers'],
            fn(array $marker): bool => $marker['offset'] !== null
        );
        $list = [];
        foreach ($this->figures['criteria'] as $otherid => $other) {
            $n = $this->count_markers($other);
            $list[] = [
                'id' => (string) $otherid,
                'url' => $this->criterion_url((string) $otherid),
                'name' => $other['name'],
                'current' => (string) $otherid === $id,
                'differs' => $n > 0,
                'count' => $n,
                'countlabel' => $n ? $this->plural('criterion_count', $n) : '',
                'option' => $n ? $this->plural('criterion_option', $n, ['name' => $other['name'], 'n' => $n]) : $other['name'],
            ];
        }
        $n = $this->count_markers($criterion);
        $levels = array_map(fn(array $level): array => [
            'label' => self::level_label($level),
            'text' => $level['text'],
        ], $criterion['levels']);
        $rows = [];
        foreach ($this->names as $raterid => $name) {
            $row = ['name' => $name, 'iseval' => false, 'cell' => $this->criterion_cell($criterion, $raterid)];
            $tally = $criterion['byrater'][$raterid] ?? null;
            $rows[] = $row + ($levels ? ['counts' => self::shares($tally['counts'] ?? array_fill(0, count($levels), 0))]
                : $this->score_row($criterion, $raterid));
        }
        $hasevaluations = $this->figures['evaluated'] > 0;
        if ($levels && $hasevaluations) {
            $rows[] = [
                'name' => $this->str('evaluations_all'),
                'iseval' => true,
                'counts' => self::shares($criterion['evaluations']['counts']),
            ];
        }
        $length = array_sum(array_map(fn(array $level): int => core_text::strlen($level['text']), $levels));
        return [
            'list' => $list,
            'allurl' => $this->url(['space' => 'criteria'])->out(false),
            'name' => $criterion['name'],
            'caption' => $this->str($levels ? 'criterion_levels_caption' : 'criterion_scores_caption', $criterion['name']),
            'compared' => $compared,
            'differs' => $n > 0,
            'verdict' => !$compared ? '' : ($n
                ? $this->plural('overview_differ', $n, ['n' => $n, 'total' => count($this->names)])
                : $this->str('overview_fine')),
            'haslevels' => !empty($levels),
            'levels' => $levels,
            'longlevels' => $length > self::LEVEL_TEXT,
            'shortlevels' => $length > 0 && $length <= self::LEVEL_TEXT,
            'max' => self::number($criterion['max']),
            'hasevaluations' => $hasevaluations,
            'rows' => $rows,
            'foot' => $this->str($compared ? 'criterion_foot_compared' : 'criterion_foot'),
        ];
    }

    /**
     * The marks one marker gave on a criterion without levels.
     *
     * @param array $criterion The criterion's figures.
     * @param int $raterid The marker.
     * @return array hasscores and, when true, mean, middle and the places on the plot.
     */
    private function score_row(array $criterion, int $raterid): array {
        $scores = $criterion['byrater'][$raterid]['scores'] ?? [];
        $evaluations = $criterion['evalbyrater'][$raterid] ?? null;
        $evalmean = $evaluations && $evaluations['n'] ? $evaluations['sum'] / $evaluations['n'] : null;
        $max = max(0.0001, $criterion['max']);
        $at = fn(float $score): float => round(100 * max(0.0, min($max, $score)) / $max, 1);
        if (!$scores) {
            return ['hasscores' => false, 'mean' => '–', 'evalmean' => '–', 'middle' => '–'];
        }
        sort($scores);
        $mean = array_sum($scores) / count($scores);
        $low = self::quantile($scores, 0.25);
        $high = self::quantile($scores, 0.75);
        return [
            'hasscores' => true,
            'mean' => format_float($mean, 1),
            'evalmean' => $evalmean === null ? '–' : format_float($evalmean, 1),
            'middle' => $this->str('range', ['low' => self::number($low), 'high' => self::number($high)]),
            'band' => $high > $low ? ['from' => $at($low), 'to' => $at($high)] : false,
            'at' => $at($mean),
            'evaluation' => $evalmean === null ? false : ['at' => $at($evalmean)],
        ];
    }

    // Scripts.

    /**
     * The scripts to check, a page at a time.
     *
     * @return array
     */
    private function export_scripts(): array {
        $scripts = $this->figures['scripts'];
        if (!$scripts) {
            $evaluated = $this->figures['evaluated'] > 0;
            return [
                'any' => false,
                'heading' => $this->str($evaluated ? 'scripts_none' : 'scripts_notyet'),
                'text' => $evaluated
                    ? $this->str('scripts_none_desc', [
                        'points' => (int) $this->figures['thresholds']['scriptpoints'],
                        'levels' => $this->figures['thresholds']['scriptlevels'],
                    ])
                    : $this->str('scripts_notyet_desc'),
                'overviewurl' => $evaluated ? '' : $this->url(['space' => 'overview'])->out(false),
            ];
        }
        $differ = array_values(array_filter(array_keys($this->names), fn(int $id): bool => $this->differs($id)));
        $filter = isset($this->names[$this->markerid]) ? $this->markerid : 0;
        $counts = array_count_values(array_column($scripts, 'raterid'));
        if ($filter) {
            $shown = array_values(array_filter($scripts, fn(array $script): bool => $script['raterid'] === $filter));
        } else {
            $shown = self::order($scripts, $differ);
        }
        $total = count($shown);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(0, min($this->page, $pages - 1));
        $from = $page * self::PER_PAGE;
        $url = fn(int $to): string => $this->url(
            ['space' => 'scripts'] + ($filter ? ['marker' => $filter] : []) + ($to ? ['page' => $to] : [])
        )->out(false);
        $options = [['id' => 0, 'label' => $this->str('scripts_all', count($scripts)), 'selected' => !$filter]];
        foreach ($this->names as $id => $name) {
            $options[] = [
                'id' => $id,
                'label' => $this->str('scripts_option', ['name' => $name, 'n' => $counts[$id] ?? 0]),
                'selected' => $id === $filter,
            ];
        }
        return [
            'any' => true,
            'options' => $options,
            'order' => $total > 1
                ? $this->str(!$filter && $differ && count($this->names) > 1 ? 'scripts_order_markers' : 'scripts_order')
                : '',
            'hasscripts' => $total > 0,
            'table' => $this->export_table(array_slice($shown, $from, self::PER_PAGE), true),
            'haspages' => $pages > 1,
            'range' => $total ? $this->str('scripts_range', [
                'from' => $from + 1,
                'to' => min($from + self::PER_PAGE, $total),
                'total' => $total,
            ]) : '',
            'previousurl' => $page > 0 ? $url($page - 1) : '',
            'nexturl' => $page < $pages - 1 ? $url($page + 1) : '',
        ];
    }

    /**
     * The scripts in the order to check them: two of each marker who differs first, then the rest. The largest
     * difference comes first in both parts, so that one marker far off does not push the others off the first page.
     *
     * @param array[] $scripts The scripts, largest difference first.
     * @param int[] $differ The markers who differ.
     * @return array[]
     */
    public static function order(array $scripts, array $differ): array {
        $first = [];
        $rest = [];
        $seen = [];
        foreach ($scripts as $script) {
            $id = $script['raterid'];
            if (in_array($id, $differ, true) && ($seen[$id] ?? 0) < self::PER_MARKER) {
                $seen[$id] = ($seen[$id] ?? 0) + 1;
                $first[] = $script;
            } else {
                $rest[] = $script;
            }
        }
        return array_merge($first, $rest);
    }

    /**
     * A table of scripts.
     *
     * @param array[] $scripts The scripts.
     * @param bool $full Whether it has the marker, the plot and the criteria far apart.
     * @return array full and rows.
     */
    private function export_table(array $scripts, bool $full): array {
        $described = $this->source->describe_scripts($this->cmid, $scripts);
        $at = fn(float $percent): float => round(max(0.0, min(100.0, $percent)), 1);
        $rows = [];
        foreach ($scripts as $key => $script) {
            $student = $described[$key];
            $gaps = array_map(fn($id): string => $this->figures['criteria'][$id]['name'], $script['gaps']);
            $mark = $at($script['percent']);
            $evaluation = $at($script['evalpercent']);
            $rows[] = [
                'name' => $student['name'],
                'groups' => implode(', ', $student['groups']),
                'marker' => $this->names[$script['raterid']] ?? '',
                'mark' => self::percent($script['percent']),
                'evaluation' => self::percent($script['evalpercent']),
                'markat' => $mark,
                'evaluationat' => $evaluation,
                'from' => min($mark, $evaluation),
                'to' => max($mark, $evaluation),
                'difference' => $this->short_offset($script['diff']),
                'hasgaps' => !empty($gaps),
                'manygaps' => count($gaps) > 1 ? $this->str('scripts_gaps', count($gaps)) : '',
                'gaps' => implode(', ', $gaps),
                'evaluationurl' => $student['evaluationurl'] ? $student['evaluationurl']->out(false) : '',
                'evaluationlabel' => $this->str('scripts_evaluation_of', $student['name']),
                'gradeurl' => $student['gradeurl']->out(false),
                'gradelabel' => $this->str('scripts_grade_of', $student['name']),
                'full' => $full,
            ];
        }
        return ['full' => $full, 'rows' => $rows];
    }

    // Shared pieces.

    /**
     * Whether a marker differs: far from the evaluations on average, or uneven against them.
     *
     * @param int $id The marker.
     * @return bool
     */
    private function differs(int $id): bool {
        return $this->figures['markers'][$id]['differs'] || $this->figures['markers'][$id]['uneven'];
    }

    /**
     * The marker shown: the one asked for, else the first who differs, else the first by name.
     *
     * @return int
     */
    private function current_marker(): int {
        if (isset($this->names[$this->markerid])) {
            return $this->markerid;
        }
        foreach (array_keys($this->names) as $id) {
            if ($this->differs($id)) {
                return $id;
            }
        }
        return array_key_first($this->names);
    }

    /**
     * The criterion shown.
     *
     * @return string|null Null when none, or one that does not exist, was asked for.
     */
    private function current_criterion(): ?string {
        return $this->criterionid !== '' && isset($this->figures['criteria'][$this->criterionid]) ? $this->criterionid : null;
    }

    /**
     * The address of one criterion.
     *
     * @param string $id The criterion.
     * @return string
     */
    private function criterion_url(string $id): string {
        return $this->url(['space' => 'criteria', 'criterion' => $id])->out(false);
    }

    /**
     * On how many criteria a marker differs.
     *
     * @param int $raterid The marker.
     * @return int
     */
    private function count_criteria(int $raterid): int {
        return count(array_filter(
            $this->figures['criteria'],
            fn(array $criterion): bool => $this->criterion_cell($criterion, $raterid)['differs']
        ));
    }

    /**
     * How many markers differ on a criterion.
     *
     * @param array $criterion The criterion's figures.
     * @return int
     */
    private function count_markers(array $criterion): int {
        return count(array_filter(
            array_keys($this->names),
            fn(int $raterid): bool => $this->criterion_cell($criterion, $raterid)['differs']
        ));
    }

    /**
     * A marker's difference on a criterion.
     *
     * @param array $criterion The criterion's figures.
     * @param int $raterid The marker.
     * @return array As cell() returns it.
     */
    private function criterion_cell(array $criterion, int $raterid): array {
        $limits = $this->figures['thresholds'];
        $diff = $criterion['compared'][$raterid]['diff'] ?? null;
        if ($criterion['levels']) {
            return $this->cell($diff, 'levels', self::SHADE_LEVELS, $limits['differlevels'], 1);
        }
        $max = max(0.0001, $criterion['max']);
        return $this->cell($diff, 'points', $max / 4, $limits['differshare'] * $max, 1);
    }

    /**
     * A difference as a sign and a number, with the same in words.
     *
     * @param float|null $diff Mark minus evaluation, on average, or null when there are too few scripts.
     * @param string $unit points or levels.
     * @param float $full The difference with the deepest shade.
     * @param float $limit The difference from which it counts as differing.
     * @param int $decimals Decimals shown.
     * @param bool $uneven Whether it differs whatever its size, because the marking is uneven.
     * @return array text (shown), label (in words), shade, differs and none (too few to compare).
     */
    private function cell(?float $diff, string $unit, float $full, float $limit, int $decimals, bool $uneven = false): array {
        if ($diff === null) {
            return ['text' => '–', 'label' => $this->str('cell_few'), 'shade' => 0, 'differs' => false, 'none' => true];
        }
        $shown = round(abs($diff), $decimals);
        $differs = $uneven || abs($diff) >= $limit;
        if ($shown == 0) {
            $text = '≈ 0';
            $label = $this->str('cell_level');
        } else {
            $number = format_float($shown, $decimals);
            $text = ($diff > 0 ? '▲ ' : '▼ ') . $number;
            $amount = $this->str($decimals === 0 && $shown == 1 ? "n{$unit}_one" : "n{$unit}", $number);
            $label = $this->str($diff > 0 ? 'cell_above' : 'cell_below', $amount);
        }
        if ($uneven) {
            $label .= ', ' . $this->str('uneven');
        } else if ($differs) {
            $label .= ', ' . $this->str('cell_differs');
        }
        return [
            'text' => $text,
            'label' => $label,
            'shade' => (int) round(self::SHADE * min(1.0, abs($diff) / $full)),
            'differs' => $differs,
            'none' => false,
        ];
    }

    /**
     * Where a marker sits against the evaluations, on a scale of SCALE points either side.
     *
     * @param int $id The marker.
     * @param bool $band Whether to show the middle half of an uneven marker's scripts.
     * @return array|bool False when there are too few scripts. Else differs, at, from, to and band.
     */
    private function plot(int $id, bool $band = false) {
        $marker = $this->figures['markers'][$id];
        if ($marker['offset'] === null) {
            return false;
        }
        $at = fn(float $points): float => round(50 + 50 * max(-self::SCALE, min(self::SCALE, $points)) / self::SCALE, 1);
        $place = $at($marker['offset']);
        return [
            'differs' => $this->differs($id),
            'at' => $place,
            'from' => min(50.0, $place),
            'to' => max(50.0, $place),
            'band' => $band && $marker['uneven'] ? ['from' => $at($marker['low']), 'to' => $at($marker['high'])] : false,
        ];
    }

    /**
     * The size of a difference: "1 point" or "12 points".
     *
     * @param float $points The difference.
     * @return string
     */
    private function points(float $points): string {
        $rounded = (int) abs(round($points));
        return $this->plural('npoints', $rounded);
    }

    /**
     * A difference from one evaluation: "26 points below", "1 point above" or "level with".
     *
     * @param float $points Mark minus evaluation.
     * @return string
     */
    private function points_from(float $points): string {
        $rounded = (int) round($points);
        if ($rounded === 0) {
            return $this->str('level_with');
        }
        return $this->str($rounded > 0 ? 'above' : 'below', $this->points($points));
    }

    /**
     * A difference in the fewest words: "12 below", "15 above" or "in line".
     *
     * @param float|null $points Mark minus evaluation, or null when it is not known.
     * @return string
     */
    private function short_offset(?float $points): string {
        if ($points === null) {
            return '–';
        }
        $rounded = (int) round($points);
        if ($rounded === 0) {
            return $this->str('in_line');
        }
        return $this->str($rounded > 0 ? 'above' : 'below', abs($rounded));
    }

    /**
     * How often each level was given, with its share of the row as the shade.
     *
     * @param int[] $counts The counts.
     * @return array[] count and share.
     */
    private static function shares(array $counts): array {
        $total = array_sum($counts);
        return array_map(fn(int $count): array => [
            'count' => $count,
            'share' => $total ? (int) round(100 * $count / $total) : 0,
        ], array_values($counts));
    }

    /**
     * What a level is called: its points, or its range of points.
     *
     * @param array $level The level: score and, in a ranged rubric, min.
     * @return string
     */
    private static function level_label(array $level): string {
        $score = self::number($level['score']);
        return isset($level['min']) && $level['min'] < $level['score'] ? self::number($level['min']) . '–' . $score : $score;
    }

    /**
     * A number with at most one decimal, and none when it is whole.
     *
     * @param float $value The number.
     * @return string
     */
    private static function number(float $value): string {
        return format_float($value, 1, true, true);
    }

    /**
     * A percentage, or a dash.
     *
     * @param float|null $value The percentage.
     * @return string
     */
    private static function percent(?float $value): string {
        return $value === null ? '–' : format_float($value, 0) . '%';
    }

    /**
     * A quantile of sorted values, by linear interpolation.
     *
     * @param float[] $sorted The values, lowest first; at least one.
     * @param float $q The quantile, from 0 to 1.
     * @return float
     */
    private static function quantile(array $sorted, float $q): float {
        $position = $q * (count($sorted) - 1);
        $below = (int) floor($position);
        $above = (int) ceil($position);
        return $sorted[$below] + ($sorted[$above] - $sorted[$below]) * ($position - $below);
    }

    /**
     * The names of the markers, in name order.
     *
     * @param int[] $ids The markers.
     * @return string[] By marker id.
     */
    private function marker_names(array $ids): array {
        global $DB;
        $fields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
        $users = $ids ? $DB->get_records_list('user', 'id', $ids, '', $fields) : [];
        $names = [];
        foreach ($ids as $id) {
            $names[$id] = isset($users[$id]) ? fullname($users[$id]) : get_string('unknownuser');
        }
        \core_collator::asort($names);
        return $names;
    }
}
