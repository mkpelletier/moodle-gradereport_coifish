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

use gradereport_coifish\fixtures\fake_moderation_source;
use gradereport_coifish\moderation_source;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/fake_moderation_source.php');

/**
 * Unit tests for the moderation section of the coordinator view.
 *
 * @package    gradereport_coifish
 * @category   test
 * @copyright  2026 South African Theological Seminary (ict@sats.ac.za)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \gradereport_coifish\output\moderation_report
 * @covers     \gradereport_coifish\moderation_source
 */
final class moderation_report_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var fake_moderation_source The figures. */
    private fake_moderation_source $source;

    /** @var int[] The markers: ann in line, ben far above, cat uneven, dan with too few scripts. */
    private array $ids = [];

    /**
     * Four markers, two criteria (one with levels, one with points) and twelve scripts to check.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        foreach (['dan' => 'Dan', 'cat' => 'Cat', 'ben' => 'Ben', 'ann' => 'Ann'] as $key => $name) {
            $this->ids[$key] = (int) $generator->create_user(['firstname' => $name, 'lastname' => 'Marker'])->id;
        }
        $this->source = new fake_moderation_source((int) $this->course->id, 2);
        $this->source->figures = $this->figures();
    }

    /**
     * A marker's figures.
     *
     * @param float|null $offset The average difference, or null with too few scripts.
     * @param bool $differs Whether it is far enough to differ.
     * @param float[]|null $band The middle half, for an uneven marker.
     * @return array
     */
    private static function marker(?float $offset, bool $differs = false, ?array $band = null): array {
        return [
            'marked' => 5,
            'complete' => 5,
            'mean' => 60.4,
            'diffs' => [],
            'pairs' => $offset === null ? 1 : 5,
            'markmean' => 60.0,
            'evalmean' => 60.0 - (float) $offset,
            'offset' => $offset,
            'low' => $band[0] ?? ($offset === null ? null : $offset - 1),
            'high' => $band[1] ?? ($offset === null ? null : $offset + 1),
            'spread' => $offset === null ? null : 2.0,
            'differs' => $differs,
            'uneven' => $band !== null,
        ];
    }

    /**
     * The figures of the activity.
     *
     * @return array
     */
    private function figures(): array {
        ['ann' => $ann, 'ben' => $ben, 'cat' => $cat, 'dan' => $dan] = $this->ids;
        $levels = [
            ['id' => 1, 'score' => 0.0, 'text' => 'None'],
            ['id' => 2, 'score' => 5.0, 'text' => 'Some'],
            ['id' => 3, 'score' => 10.0, 'text' => 'Many'],
        ];
        $tally = ['counts' => [1, 3, 1], 'sum' => 25.0, 'n' => 5, 'scores' => [0.0, 5.0, 5.0, 5.0, 10.0]];
        $points = ['counts' => [], 'sum' => 60.0, 'n' => 4, 'scores' => [18.0, 12.0, 14.0, 16.0]];
        $compare = fn(float $a, float $b, float $c): array => [
            $ann => ['n' => 5, 'diff' => $a],
            $ben => ['n' => 5, 'diff' => $b],
            $cat => ['n' => 5, 'diff' => $c],
            $dan => ['n' => 1, 'diff' => null],
        ];
        $scripts = [];
        // Ben has the ten largest differences, then Cat two and Ann one.
        for ($i = 1; $i <= 10; $i++) {
            $scripts[] = $this->script($i, $ben, 80.0, 40.0 + $i, $i === 1 ? ['k1', 'k2'] : []);
        }
        $scripts[] = $this->script(11, $cat, 40.0, 55.0);
        $scripts[] = $this->script(12, $cat, 70.0, 56.0, ['k2']);
        $scripts[] = $this->script(13, $ann, 70.0, 59.0);
        return [
            'criteria' => [
                'k1' => [
                    'name' => 'Use of sources', 'levels' => $levels, 'max' => 10.0,
                    'byrater' => [$ann => $tally, $ben => $tally, $cat => $tally, $dan => $tally],
                    'evaluations' => $tally, 'evalbyrater' => [], 'compared' => $compare(0.0, 1.2, -0.4),
                ],
                'k2' => [
                    'name' => 'Style', 'levels' => [], 'max' => 20.0,
                    'byrater' => [$ann => $points, $ben => $points, $cat => $points],
                    'evaluations' => $points, 'evalbyrater' => [$ann => $points], 'compared' => $compare(0.4, 2.0, -1.9),
                ],
            ],
            'markers' => [
                $dan => self::marker(null),
                $cat => self::marker(-6.0, false, [-14.0, 0.8]),
                $ben => self::marker(24.6, true),
                $ann => self::marker(0.3),
            ],
            'marked' => 20,
            'evaluated' => 16,
            'allevaluated' => 16,
            'scripts' => $scripts,
            'anonymous' => false,
            'thresholds' => [
                'minpairs' => 3, 'differpoints' => 10.0, 'unevenspread' => 12.0, 'differlevels' => 0.5, 'differshare' => 0.1,
                'scriptpoints' => 10.0, 'scriptlevels' => 2, 'scriptshare' => 0.25, 'samplepermarker' => 10,
            ],
        ];
    }

    /**
     * A script to check.
     *
     * @param int $studentid The student.
     * @param int $raterid The marker.
     * @param float $mark The mark.
     * @param float $evaluation The evaluation.
     * @param string[] $gaps The criteria far apart.
     * @return array
     */
    private function script(int $studentid, int $raterid, float $mark, float $evaluation, array $gaps = []): array {
        return [
            'studentid' => $studentid, 'raterid' => $raterid, 'evalid' => $studentid, 'percent' => $mark,
            'evalpercent' => $evaluation, 'diff' => $mark - $evaluation, 'gaps' => $gaps,
        ];
    }

    /**
     * The template data and HTML of a space.
     *
     * @param mixed ...$args What follows the course in the constructor.
     * @return array The data and the HTML.
     */
    private function render(...$args): array {
        global $PAGE;
        $PAGE->set_url('/grade/report/coifish/index.php');
        $output = $PAGE->get_renderer('core');
        $data = (new moderation_report($this->source, (int) $this->course->id, ...$args))->export_for_template($output);
        $html = $output->render_from_template('gradereport_coifish/moderation_report', $data);
        $this->assertStringNotContainsString('[[', $html);
        return [$data, $html];
    }

    /**
     * The overview names the markers who differ, in name order, and says what to do next.
     */
    public function test_overview(): void {
        $this->source->sample = 3;
        [$data, $html] = $this->render();
        $overview = $data['overview'];
        $this->assertSame(5, $data['cmid']);
        $this->assertSame([false, 4, 2, 13], array_map(
            fn(array $space) => $space['hascount'] ? $space['count'] : false,
            $data['spaces']
        ));
        $this->assertSame('2 of 4 markers differ from the evaluations', $overview['heading']);
        $this->assertSame(['Ben Marker', 'Cat Marker'], array_column($overview['markers'], 'name'));
        $this->assertSame(['25 points higher', 'uneven'], array_column($overview['markers'], 'text'));
        $this->assertSame(['Ann Marker', 'Dan Marker'], array_column($overview['notes'], 'names'));
        $this->assertSame('Check 13 scripts', $overview['tocheck']['heading']);
        $this->assertSame('Evaluate 3 more marked scripts', $overview['sample']['button']);
        $this->assertStringContainsString('id="coifish-mod-sample"', $html);
        $this->assertStringContainsString('value="evaluatesample"', $html);
        // Only the overview is on the page.
        $this->assertStringNotContainsString('coifish-mod-grid', $html);
        $this->assertStringNotContainsString('coifish-mod-scripts', $html);
    }

    /**
     * The markers open on the first one who differs, and stay in name order.
     */
    public function test_markers(): void {
        [$data, $html] = $this->render(5, 'markers');
        $markers = $data['markers'];
        $this->assertSame(['Ann Marker', 'Ben Marker', 'Cat Marker', 'Dan Marker'], array_column($markers['list'], 'name'));
        $this->assertSame('Ben Marker', $markers['name']);
        $this->assertSame('25 points above the evaluations, on average', $markers['verdict']);
        $this->assertSame(['in line', '25 above', '6 below', '–'], array_column($markers['list'], 'offset'));
        $this->assertSame('differs on every criterion', $markers['list'][1]['criteria']);
        $this->assertSame('Differs on 2 of 2 criteria', $markers['criteriaheading']);
        $this->assertSame(['▲ 1.2', '▲ 2.0'], array_column(array_column($markers['criteria'], 'cell'), 'text'));
        $this->assertCount(2, $markers['table']['rows']);
        $this->assertSame('See all 10', $markers['alllabel']);
        $this->assertStringContainsString('1.2 levels above the evaluations, differs', $html);

        // An uneven marker has the middle half of their scripts in words and on the plot.
        [$data, $html] = $this->render(5, 'markers', $this->ids['cat']);
        $this->assertSame(
            '6 points below the evaluations, on average, and uneven from script to script',
            $data['markers']['verdict']
        );
        $this->assertStringContainsString('from 14 points below to 1 point above the evaluation', $html);
        $this->assertSame('No criterion differs', $data['markers']['criteriaheading']);

        // Too few scripts: that is all that is said.
        [$data, $html] = $this->render(5, 'markers', $this->ids['dan']);
        $this->assertStringContainsString('1 of their 5 marked scripts has an evaluation. 3 are needed to compare.', $html);
        $this->assertFalse($data['markers']['hascriteria']);
    }

    /**
     * The grid has a cell for every criterion and marker, and a criterion has its own page.
     */
    public function test_criteria(): void {
        [$data, $html] = $this->render(5, 'criteria');
        $grid = $data['criteria'];
        $this->assertSame(['≈ 0', '▲ 1.2', '▼ 0.4', '–'], array_column($grid['rows'][0]['cells'], 'text'));
        $this->assertSame([false, true, false, false], array_column($grid['rows'][0]['cells'], 'differs'));
        $this->assertSame('1 of 4', $grid['rows'][0]['count']);
        $this->assertSame('in points, out of 20', $grid['rows'][1]['unit']);
        // The uneven marker differs overall, as in the overview.
        $this->assertSame([false, true, true, false], array_column($grid['overall']['cells'], 'differs'));
        $this->assertStringContainsString('uneven from script to script', $grid['keyuneven']);
        $this->assertStringContainsString('table-reboot coifish-mod-grid', $html);

        [$data, $html] = $this->render(5, 'criteria', 0, 'k1');
        $this->assertSame(['0', '5', '10'], array_column($data['criterion']['levels'], 'label'));
        $this->assertCount(5, $data['criterion']['rows']);
        $this->assertTrue($data['criterion']['rows'][4]['iseval']);
        $this->assertSame([20, 60, 20], array_column($data['criterion']['rows'][0]['counts'], 'share'));
        $this->assertStringContainsString('1 of 4 markers differs from the evaluations', $html);
        $this->assertFalse($data['levelhelp']);

        [$data, $html] = $this->render(5, 'criteria', 0, 'k2');
        $this->assertSame('15.0', $data['criterion']['rows'][0]['mean']);
        $this->assertSame('13.5 to 16.5', $data['criterion']['rows'][0]['middle']);
        $this->assertSame('–', $data['criterion']['rows'][1]['evalmean']);
        $this->assertFalse($data['criterion']['rows'][3]['hasscores']);
        $this->assertStringContainsString('coifish-mod-score', $html);

        // A criterion that does not exist shows the grid.
        [$data] = $this->render(5, 'criteria', 0, 'zz');
        $this->assertArrayHasKey('criteria', $data);
    }

    /**
     * Long level descriptions go in a pop-up, and a ranged level shows its range.
     */
    public function test_level_descriptions(): void {
        $this->source->figures['criteria']['k1']['levels'][1]['min'] = 1.0;
        $this->source->figures['criteria']['k1']['levels'][2]['text'] = str_repeat('Many sources. ', 20);
        [$data, $html] = $this->render(5, 'criteria', 0, 'k1');
        $this->assertSame('1–5', $data['criterion']['levels'][1]['label']);
        $this->assertTrue($data['criterion']['longlevels']);
        $this->assertStringContainsString('id="coifish-mod-levels"', $html);
    }

    /**
     * The scripts: two of each marker who differs first, in pages, with a filter by marker.
     */
    public function test_scripts(): void {
        [$data, $html] = $this->render(5, 'scripts');
        $scripts = $data['scripts'];
        $names = array_column($scripts['table']['rows'], 'name');
        $this->assertSame(['Student 1', 'Student 2', 'Student 11', 'Student 12', 'Student 3'], array_slice($names, 0, 5));
        $this->assertCount(moderation_report::PER_PAGE, $names);
        $this->assertSame('1 to 8 of 13', $scripts['range']);
        $this->assertSame('', $scripts['previousurl']);
        $this->assertStringContainsString('page=1', $scripts['nexturl']);
        $this->assertSame('Use of sources, Style', $scripts['table']['rows'][0]['gaps']);
        $this->assertSame('39 above', $scripts['table']['rows'][0]['difference']);
        // A script whose evaluation the viewer may not open has only the link to grade it.
        $this->assertStringContainsString('aria-label="Evaluation of Student 1"', $html);
        $this->assertStringNotContainsString('aria-label="Evaluation of Student 2"', $html);
        $this->assertStringContainsString('aria-label="Grade Student 2"', $html);

        // A page past the end shows the last one.
        [$data] = $this->render(5, 'scripts', 0, '', 9);
        $this->assertSame('9 to 13 of 13', $data['scripts']['range']);
        $this->assertSame('', $data['scripts']['nexturl']);

        [$data] = $this->render(5, 'scripts', $this->ids['cat']);
        $this->assertSame(['Student 11', 'Student 12'], array_column($data['scripts']['table']['rows'], 'name'));
        $this->assertFalse($data['scripts']['haspages']);

        [$data, $html] = $this->render(5, 'scripts', $this->ids['dan']);
        $this->assertStringContainsString('No scripts to check for this marker.', $html);
    }

    /**
     * Before any evaluation there is nothing to compare, and evaluating a sample is the thing to do.
     */
    public function test_no_evaluations_yet(): void {
        $figures = &$this->source->figures;
        $figures['evaluated'] = $figures['allevaluated'] = 0;
        $figures['scripts'] = [];
        $figures['markers'] = array_map(fn(): array => ['pairs' => 0] + self::marker(null), $figures['markers']);
        foreach ($figures['criteria'] as &$criterion) {
            $criterion['compared'] = [];
        }
        $this->source->sample = 12;
        [$data, $html] = $this->render();
        $this->assertSame('The markers cannot be compared yet', $data['overview']['heading']);
        $this->assertTrue($data['overview']['sample']['main']);
        $this->assertStringContainsString('Evaluate 12 marked scripts', $html);
        [$data, $html] = $this->render(5, 'criteria');
        $this->assertStringContainsString('Choose a criterion', $html);
        [$data, $html] = $this->render(5, 'criteria', 0, 'k1');
        $this->assertCount(4, $data['criterion']['rows']);
        $this->assertStringNotContainsString('Difference', $html);
        [$data, $html] = $this->render(5, 'scripts');
        $this->assertStringContainsString('No scripts to check yet', $html);
        [$data, $html] = $this->render(5, 'markers');
        $this->assertStringContainsString('0 of their 5 marked scripts have an evaluation.', $html);

        // Evaluations of work that nobody has marked yet do not help either, and the overview says why.
        $figures['allevaluated'] = 9;
        [, $html] = $this->render();
        $this->assertStringContainsString('The evaluations so far are of work that has not been marked.', $html);
    }

    /**
     * One marker, who does not differ.
     */
    public function test_one_marker(): void {
        $ann = $this->ids['ann'];
        $this->source->figures['markers'] = [$ann => self::marker(0.3)];
        $this->source->figures['scripts'] = [];
        [$data, $html] = $this->render();
        $this->assertSame('This marker does not differ from the evaluations', $data['overview']['heading']);
        $this->assertStringContainsString('Nothing to check', $html);
        [$data, $html] = $this->render(5, 'markers');
        $this->assertTrue($data['markers']['solo']);
        $this->assertStringNotContainsString('coifish-mod-list', $html);
    }

    /**
     * A course with nothing to moderate, and an activity with nothing marked.
     */
    public function test_nothing_to_show(): void {
        $this->source->activities = [
            ['cmid' => 4, 'name' => 'Not marked', 'marked' => 0],
            ['cmid' => 5, 'name' => 'Essay', 'marked' => 20],
        ];
        // The first activity with marking is shown, also when the one asked for is not in the course.
        $this->assertSame(5, (new moderation_report($this->source, (int) $this->course->id))->get_cmid());
        $this->assertSame(5, (new moderation_report($this->source, (int) $this->course->id, 99))->get_cmid());
        $this->source->figures['marked'] = 0;
        [$data, $html] = $this->render(4);
        $this->assertFalse($data['hasmarking']);
        $this->assertStringContainsString('Nothing has been marked with the grading form', $html);
        $this->source->activities = [];
        [, $html] = $this->render();
        $this->assertStringContainsString('No assignment or forum in this course', $html);
    }

    /**
     * Names are escaped wherever they appear.
     */
    public function test_names_are_escaped(): void {
        global $DB;
        $DB->set_field('user', 'lastname', '<b>Bold</b>', ['id' => $this->ids['ben']]);
        $this->source->figures['criteria']['k1']['name'] = 'Sources & <i>notes</i>';
        foreach ([['overview'], ['markers'], ['criteria'], ['criteria', 0, 'k1'], ['scripts']] as $args) {
            [, $html] = $this->render(5, ...$args);
            $this->assertStringNotContainsString('<b>Bold</b>', $html);
            $this->assertStringNotContainsString('<i>notes</i>', $html);
        }
    }

    /**
     * Without Teach Assist, or where it is not used, there is no source and so no moderation section.
     */
    public function test_no_source_without_teach_assist(): void {
        $this->assertNull(moderation_source::for_course((int) $this->course->id, 2));
    }

    /**
     * The section needs its own capability, which only managers have by default.
     */
    public function test_capability(): void {
        $context = \context_course::instance($this->course->id);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $manager = $this->getDataGenerator()->create_and_enrol($this->course, 'manager');
        $this->assertFalse(has_capability('gradereport/coifish:viewmoderation', $context, $teacher));
        $this->assertTrue(has_capability('gradereport/coifish:viewmoderation', $context, $manager));
    }
}
