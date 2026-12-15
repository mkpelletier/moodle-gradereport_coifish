# Changelog

## [2.16.1] - 2026-12-15

Dark mode across the whole report, not only the moderation section.

### Fixed
- **Illegible cards and text in dark mode, notably with the Simple course format.** The report's panels, cards, chips, bars and muted text were drawn in fixed light-theme colours, so in dark mode they stayed white under light text, or turned dark under dark text. They are now built from Bootstrap's colour variables, which Boost and Boost Union switch for dark mode, and coloured text (green, red, amber, blue and the report's own green) gets lighter shades in dark mode. Light mode looks as before.
- **The Simple course format's dark mode** leaves Bootstrap's variables light, so the report now gives them the format's dark palette itself: on the report's pages, on the report shown in a user's course profile, and in the student pulse on the course page. Cards and dialogs sit one step lighter than the page, as in the format, and links, buttons and chips are no longer washed out by the format's link brightening.
- **Bootstrap pieces that stay light in dark mode:** table header rows (`table-light`), highlighted table rows, green / red / blue text, the self-regulation explanation panels (`bg-light`, now `bg-body-tertiary`) and close buttons.
- **The risk quadrant chart** drew its threshold lines, quadrant labels, axis titles and grid in black; they now follow the page's text colour. The sociogram's links and node rims likewise.

## [2.16.0] - 2026-12-14

The coordinator tab gains a second section: the moderation of marking, moved here from Teach Assist.

### Added
- **Moderation of marking, in the coordinator tab.** Compares the markers of an assignment or forum with each other, using the advisory evaluations of the same scripts as a common yardstick. Four spaces, shown one at a time: *Overview* (which markers differ, and what to do next), *Markers* (one marker in full), *Criteria* (a grid of criteria by markers, and the levels given for one criterion) and *Scripts to check* (every script whose mark and evaluation are far apart, eight to a page, with a filter by marker). A difference is presented as a reason to look again, not as a fault, and markers are never ranked. Nothing in it changes a grade.
- The figures come from the optional plugin Teach Assist (`local_teachassist`). It needs Teach Assist 0.17.0 or later. Where it is not installed, not used in the course or not open to the user, the coordinator tab is exactly as before.
- New capability `gradereport/coifish:viewmoderation`, for managers by default. It is needed on top of `gradereport/coifish:viewcoordinator`, because the section lists students' marks and compares named markers. On a site where Teach Assist had the report, every role with `local/teachassist:moderate` gets it during the upgrade, provided Teach Assist is not upgraded first.
- The section follows the dark mode of Boost, Boost Union and the Simple course format.

## [2.15.0] - 2026-11-24

The second step of the All participants redesign: missed due dates, one activity at a time.

### Added
- **Missed due dates, by activity.** The *Act now* section now has one card per assignment, quiz or graded forum whose due date has passed with work still missing, newest first. Each card shows when it closed, how many students did not submit / attempt / post, a done / excused / missing bar, and the students (under "Students"), plus who was not counted and why (user override, group override or extension). Activities that closed more than 14 days ago are folded under "N older activities".
- **"Message all N" for an activity.** Opens the composer on the group message action with that activity's missing students as recipients and a new *deadline* template. Three new placeholders are filled in when the message is sent: `{activityname}`, `{duedate}` and `{activitylink}`. They also work in announcements and record-only interventions logged from the card.
- **Contact tracking per activity.** Interventions now record which activity they were about (new `cmid` column on `gradereport_coifish_intv`, with an upgrade step and privacy metadata). A card shows "Not contacted" or "Messaged <date>", and once contacted its button becomes "Follow up with N". The card updates as soon as a message is sent, without reloading.
- The `log_intervention` and `dispatch_intervention` web services take an optional `cmid`, which must belong to the course.

### Changed
- **Section order now matches the agreed design.** *Act now* holds the missed due date cards; *Watch* holds "Students requiring attention"; *Understand* holds the class-wide diagnostic cards ("Class-wide patterns") followed by course health.
- **The cohort "Missed deadlines" diagnostic card is removed.** The activity cards replace it. Its sensitivity triggers and strings are removed with it.
- **Missed-deadline counting skips activities hidden from students, and counts students with an assignment extension that has not run out as excused.** Both previously counted as missed, in the cards, the attention list and the `{missedwork}` placeholder alike. The per-student and per-activity views now come from one shared calculation (`report::classify_missed_work()`).

### Fixed
- **A duplicated wrapper `<div>` in the insights view (2.14.0)** left an unclosed element around the whole page. Browsers recovered silently, so nothing looked wrong.
- **Activity names with characters such as `&` were double-escaped** in the "Missed …" concern chip and its tooltip (2.14.0).

## [2.14.0] - 2026-11-24

The first step of the All participants redesign: the insights view is reorganised around what a teacher should do this week.

### Changed
- **Three sections: Act now, Watch and Understand.** The All participants insights view is grouped into three bands, each on a faint tint mixed from the theme's own colours (so they follow custom themes and dark mode). *Act now* holds "Students requiring attention"; *Watch* holds the class-wide diagnostic cards and course design notices; *Understand* holds the presence breakdowns, grade distribution, chart pop-ups and cross-group comparison.
- **"Students requiring attention" moved to the top and now includes a single missed due date.** It used to need two or more risk flags, so a student whose only problem was a missed quiz or assignment never appeared. A missed due date, or a moderate or high risk profile from previous courses, is now enough on its own. Students with missed due dates come first (most missed first), then by number of concerns.
- **Concerns are shown as coloured chips** (missed due dates, below pass mark, inactive, low presence, extensions, prior-course risk) instead of a comma-separated list. A single missed activity is named ("Missed Quiz 3"); hovering a "missed" or "prior-course risk" chip lists the activities or the risk factors. The table drops the per-presence and missed/extension count columns, which the chips now cover. "Below 50%" now reads "Below pass mark (n%)" and uses the configured pass mark.
- **Message students from the list.** Each row has a checkbox, with "select all" and a one-click "Select the N students with missed due dates". "Message selected" opens the intervention composer with those students as recipients and the group message action already chosen. When every selected student has missed a due date, the composer uses the missed-work template, so `{missedwork}` lists each student's own missed activities. Intervention triggers can now preselect an action with `data-default-action`.
- **Prior-course risk replaces the separate Early warning table.** The longitudinal early warnings from local_coifish appear as a "Prior-course risk" chip on the attention list. The same course setting (show longitudinal profiles) still controls it, and withdrawn students are left out (fixed in local_coifish 1.8.1).
- **The risk quadrant and sociogram open in pop-ups.** They no longer take up the page; each has a card under "Explore class patterns" in the Understand section and is drawn when its pop-up first opens. The site settings that hide either chart still apply.
- The summary chip "At risk" is now "Need attention", matching the list it counts.

## [2.13.1] - 2026-11-11

### Fixed
- **"Recently inactive" now counts all course activity, not just forum posts.** The Recently inactive chips and the "Recently inactive students" card only looked at a student's last forum post, so a student who had just attempted a quiz, submitted work or opened the course was still listed as inactive for as long as they hadn't posted. A student's last activity is now the most recent of their last course access, their last logged event in the course (which also covers the mobile app) and their last forum post. Students who have been active before but have done nothing within the inactivity window are flagged; students who have never accessed the course remain on the "Students not accessing the course" card. The card text, methodology and the inactivity-threshold setting description are updated to match.
- **The per-group "Disengagement cluster in group" comparison can fire again.** Its inactive-student count read an undefined variable and was always 0. It now uses the same rule as the cohort-wide list, via the new `report::get_cohort_recency()`.

## [2.13.0] - 2026-10-12

### Added
- **Pass-mark warning colours in the table view.** In a student's grade report, a graded assessment below the pass mark is now shown in red with a warning icon, and one at or above the pass mark but within the new borderline band is shown in amber. The same applies to each category's mark average. The course **Mark average** row (based on graded items only) turns red or amber instead of always being green, in bold, with a tooltip saying what average is needed on the remaining assessments to reach the pass mark, or that the pass mark can no longer be reached. The tooltip addresses the student ("You need...") in their own view and refers to "This student" for teachers. Ungraded, not-yet-posted and extra-credit items are never flagged, and the **Marks achieved** row is unchanged because it counts ungraded work as zero.
- **Borderline band setting** (`threshold_borderline`, default 10 percentage points) under Grade thresholds. Set it to 0 to turn the amber band off.
- **Demo generator covers the student pulse dashboard and the new colours.** `cli/generate_demo.php` now enables the pulse dashboard for the demo course and writes five fortnights of pulse history per student, so the modal opens the first time each student enters the course. It adds two students, one failing and one just above the pass mark, and gives every demo student a login (first name plus the course ID, password printed at the end of the run). The new `--reset-pulse=COURSEID` option re-arms the modal for every student in a course, for retaking screenshots.

## [2.12.1] - 2026-10-02

### Fixed
- **A grade hidden for an individual student is no longer shown to that student.** The student report only checked whether the grade item was hidden for the whole class, so a mark hidden for one student in the gradebook (including "hidden until" a date) was still displayed. Such a grade is now treated as not posted: the row shows "Not posted", and it is left out of the running totals, progress bars, goal planner and score-based widgets. Category and course totals are recalculated without hidden grades, so a hidden mark cannot be worked out from them. The feedback widget no longer lists an assignment whose grade is hidden for the student, and the teacher summary's running averages skip individually hidden grades as they already did hidden items. Teachers who turn on "show hidden" still see the real marks and totals.

## [2.12.0] - 2026-09-28

### Added
- **Live-session (BigBlueButton) interaction feeds the CoI presence triad.** A new `live_sessions` analyser reads `mod_bigbluebuttonbn`'s own logs. With the BBB meeting-events analytics callback enabled, it uses each attendee's per-session summary (duration, talk time, chats, raised hands, poll votes); otherwise it falls back to join records. Each held session is classed as *facilitated* (a course teacher attended) or *peer* (students only, e.g. role-plays). The BBB moderator flag is not used, because role-play rooms often make every student a moderator. Group-mode rooms count only for their group, and peer sessions in an open room count only for students who use that room.
  - **Social presence:** the BBB signal is now sessions attended out of those open to the student, credited more for taking a fair share of the conversation, with peer-only sessions weighted extra (`sp_bbb_peer_multiplier`, default 2×). The Community engagement widget shows live sessions and minutes speaking and blends them into its level. The Peer connection widget counts classmates met in small live sessions (≤ 8 students).
  - **Adaptive BBB weight:** the BBB social-presence weight scales with the course's live-session intensity (about 4 weighted sessions per student = unchanged, clamped to 0.5×–3×; `sp_bbb_adaptive`, on by default).
  - **Per-course social-presence weights:** course settings can override each `sp_weight_*` value and the adaptive toggle.
  - **Teaching presence:** a student's teaching presence blends feedback review with attending facilitated live sessions (`tp_weight_live`, default 30%); students with no graded feedback yet are scored on live contact alone and can now be flagged. The teaching-presence card gains a "Live sessions facilitated" metric (sessions held and student reach), and the Feedback loop widget shows live sessions with the lecturer. The risk-quadrant engagement index uses the blended rate.
- **Faculty scores use real live teaching.** In the coordinator teacher-engagement score, the live-session indicator is now 60% frequency (sessions the teacher attended, plus part credit, `faculty_bbb_peer_credit` (default 0.5), for student-only sessions in rooms they are responsible for: their group's room, else the activity they created) and 40% reach (share of their students who joined at least one of those sessions). Recording views and activity edits no longer count. Its weight scales with the course's live-session intensity (same adaptive setting as social presence; 8% at the reference, e.g. 19% in a role-play-heavy course), and it is dropped, with its weight shared across the other indicators, in courses that hold no live sessions. `live_sessions::get_teacher()` and `live_sessions::score_teacher()` expose the same measure to local_coifish's lecturer profile.
- **Coordinator breakdown chart matches the composite.** The chart now plots each teacher's server-computed weighted contributions (it previously used its own hardcoded weights and omitted live sessions), and the methodology table shows the weights actually applied.
- **Shared API for local_coifish.** `report::blend_live_social()` is the single social-presence blend used by the Community widget and local_coifish snapshots; `live_sessions::get_teacher()`, `score_teacher()` and `has_sessions_between()` supply live-teaching metrics to local_coifish's lecturer profile.
- **Demo generator:** `cli/generate_demo.php` now adds a lecturer, a weekly facilitated BBB seminar, group role-play rooms (with meeting-events analytics, plus one join-only session) and enables the CoI widgets. The new `--ended` option makes the course finish yesterday so local_coifish snapshots it.

### Changed
- **Social signals without opportunity are left out.** In the cohort social-presence composite, forum participation is dropped (and its weight redistributed) for a student with no forum discussions visible to them, as BBB already was for a student with no live sessions open to them; the Community widget and local_coifish do the same via `report::blend_live_social()`. Previously a course without forums capped every student's social presence at about half.
- `report::SOCIAL_METRIC_VERSION` is now 3. `get_social_weights()` and `get_social_weights_signature()` accept an optional course id; the signature appends `-adapt` when adaptive weighting is on.
- Methodology texts no longer quote fixed 50/20/15/15 weights, which have been configurable since 2.10.0.

### Fixed
- **Recording views no longer count as live-session attendance.** The cohort BBB signal previously counted any BBB log row (including `Played` recordings and activity edits) and treated a recurring room as a single session.
- **Peer connection no longer undercounts peers.** Peers replied to and peers who replied were combined with `max()` rather than a union.
- **Coordinator view and self-regulation widget now work on PostgreSQL.** The "active days" and "resource revisiting" queries used MySQL's `FROM_UNIXTIME()`, which PostgreSQL lacks; they now count distinct UTC day buckets (`FLOOR(timecreated / 86400)`).

## [2.11.1] - 2026-09-10

### Changed
- **Missed-deadlines cohort card is shown whenever any student has missed work.** Previously it only appeared once the cohort trigger (≥ 3 students or ≥ 15% at normal sensitivity) was reached, so one or two students missing a due date were never surfaced. The card now appears for a single affected student, is listed first, names the affected students in its action, and lists each student's missed activities in the drill-down. The cohort trigger now escalates the card to high priority instead of gating it. The intervention button targets exactly the affected students with the "missing work" template.
- **Low course engagement drill-down shows last course access** (from `{user_lastaccess}`), or "Never accessed the course".

### Fixed
- **Zero-weighted grade categories are shown in the table view when visible.** Categories with a weight of 0 (e.g. required, completion-tracked work that doesn't count towards the grade) were always hidden, even with "show hidden" on. Only the category's visibility now decides whether it is hidden; zero-weight items inside such categories are shown too. Zero-weight categories are excluded from the running total.
- **"Feedback not reviewed" is no longer shown when the student has no graded work to review.** The feedback-loop widget flagged risk with zero graded items; the card, its stat chip and the declining-trend feedback cross-reference now require graded work.
- **Cohort insights no longer throw a database error with the core messaging source.** The peer-messaging query reused one set of named parameters for two IN clauses.

## [2.11.0] - 2026-06-29

### Added
- **Student pulse dashboard (site default + per-course override).** A self-referenced, gamified progress modal shown to students on course entry, once per period. Site-wide defaults (enabled, frequency) are set in the report's admin settings and can be overridden per course (use site default / on / off, and a per-course frequency). The modal presents each measure as a friendly level — marks show the real percentage; the others use a five-step scale (Just getting going → Excellent) — with period-over-period direction, an improving-streak and personal-best badge, and a course-aware "things to try next" that falls back to upcoming assignment/quiz deadlines (within a frequency-scaled horizon) when no metric action applies. A help control in the modal explains what it is and how often it appears. Strictly self-referenced — no peer comparison; off by default. A daily scheduled task (`build_student_pulse`) captures one snapshot per student per period into a new `gradereport_coifish_student_pulse` table, sourcing metrics from the `local_coifish` analytics snapshot, so the modal renders only precomputed data (no analytics run on the page load). The modal is injected via the `before_footer_html_generation` hook on the course page and shown by an AMD module. Students can dismiss a modal (it returns next period) or permanently mute it per course (via a new `mute_pulse` web service); both preferences and the snapshot table are declared in the privacy provider for export and deletion. Accessibility: shape-plus-text trend cues (not colour alone), labelled dialog, and screen-reader text on deltas.

## [2.10.0] - 2026-06-29

### Added
- **"CoIFish Insights" node in the course "More" menu.** A `gradereport_coifish_extend_navigation_course()` hook adds a one-click link straight to the teacher cohort-insights view (`?view=insights`), so faculty no longer have to open the gradebook report and switch tabs to reach the analytics. The node is shown only to graders (`moodle/grade:viewall`) when the insights surface is enabled for the course, and is hosted in the report plugin itself so it never depends on the optional `local_coifish` sibling. The tri-state insights gate (course override → site default) is now resolved by a single shared `gradereport_coifish_insights_enabled()` helper that the summary view, student view and the new nav node all call, replacing two duplicated copies of the rule.
- **Course Access prescriptive cohort card.** A new behavioural-engagement diagnostic flags students with no recent course access (from `{user_lastaccess}`), with students who have never accessed only flagged once the course has been running longer than the inactivity window. It carries a diagnostic, a recommended check-in intervention (mapped to the `stale` intervention-template family), and a full methodology/rationale detail modal. Course access is deliberately surfaced **separately from** the Community of Inquiry presences: logging in is behavioural engagement, not social/cognitive/teaching presence, so it informs early-warning outreach without distorting the CoI scores.

### Changed
- **Social-presence composite weights are now admin-configurable.** The forum / BigBlueButton / collaborative / peer-messaging sub-weights are exposed as sliders (`gradereport_coifish/sp_weight_*`), mirroring the existing feedback-quality weights, so the forum signal can be de-emphasised per institution. Weights are resolved once per cohort via `report::get_social_weights()` and normalised at calculation time; when BigBlueButton is not in use its weight is redistributed proportionally across the remaining signals. Defaults reproduce the previous 50/20/15/15 behaviour for BBB courses.
- **Social-presence metric is now versioned.** `report::SOCIAL_METRIC_VERSION` plus `report::get_social_weights_signature()` give longitudinal consumers a stable signature to record, so a later weight change does not silently make historical social-presence scores non-comparable.

## [2.9.0] - 2026-06-18

### Changed
- **Cohort feedback coverage now applies the grade-type heuristic, not just the manual exclusion list.** Scale-graded (complete/incomplete) assignments are dropped from a lecturer's coverage denominator and text analysis by default, since these are typically self-study activities that never receive written feedback. The cohort task reads both shared `local_coifish` config keys — `feedback_excluded_cmids` (forced out) and `feedback_included_cmids` (forced back in) — and applies a single combined clause per query: `AND a.id NOT IN (excluded) AND (a.grade >= 0 OR a.id IN (included))`, so point-graded and coordinator-included assignments count while scale-graded ones are excluded unless overridden. The cmid→assign-instance mappings are now memoised on the task (computed once per run, not per course). When both lists are empty the clause collapses to `AND a.grade >= 0`.
- **The per-assignment breakdown now reports `scalegraded`.** `get_assignment_feedback_breakdown` selects the assign grade type and flags each row as scale-graded, so the sibling `local_coifish` drill-down can badge auto-excluded assignments and offer per-assignment include/exclude overrides without a second query.

## [2.8.1] - 2026-06-17

### Changed
- **Cohort feedback coverage now honours the coordinator's "not feedback-relevant" exclusion list.** Assignments that a coordinator marks in the sibling `local_coifish` plugin as never receiving written feedback (complete/incomplete self-study activities) are read from the shared config key `local_coifish/feedback_excluded_cmids` and dropped from a lecturer's cohort coverage — from both the denominator (graded items) and the depth/quality/personalisation text analysis. The marked `course_modules.id` values are mapped to assign instance ids once and applied via a single `NOT IN` clause on each query, so an excluded assignment contributes nothing. Coverage now reflects only assignments where feedback is expected, and refreshes on the next scheduled task run. When the list is empty (or `local_coifish` is absent) nothing changes.

### Fixed
- **Unified Grader feedback no longer inflates a lecturer's per-assignment depth without backing coverage.** The assignment-level breakdown gathered UG submission comments by cmid and author with no grade filter and no per-student match, while coverage only credited a UG comment that matched a graded student row. An assignment could therefore show 0% coverage yet a non-zero depth/quality. The text source is now joined to `assign_grades` on the matching `(assignment, student, grader)` graded item (`grade >= 0`), keeping it a single grouped query, so the depth/quality source is consistent with coverage — an assignment with 0 coverage now shows 0 depth.

## [2.8.0] - 2026-06-17

### Added
- **Assignment-level feedback-quality breakdown.** A new `\gradereport_coifish\report::get_assignment_feedback_breakdown($courseid, $teacherid)` decomposes a lecturer's composite feedback score down to the individual assignments they graded, so a coordinator can tell which assignments drag the score down — distinguishing an assignment that needs redesign from a lecturer who needs support. Each row reports coverage, depth, quality, personalisation, the weighted composite, and the graded/with-feedback counts, ordered worst-composite-first. The four text sub-scores are recomputed per assignment with the same formulas as the cohort metric (shared via a new `feedback_scorer` helper so they cannot drift), and the course-level structured-grading score is folded in via the configured weights. Every per-assignment aggregate is produced by a query grouped by the assign instance — there is no per-assignment query loop.

### Changed
- **Feedback-scoring primitives are now a shared public API.** The cohort task's scoring primitives (`has_multimedia_feedback`, `media_word_equivalent`, `score_comment_quality`, `get_structured_grading_score`) are now `public static` and called directly by the assignment-level `feedback_scorer`, replacing a reflection-based bridge into the task's internals. `report::get_unifiedgrader_enabled_modnames()` is now memoised per request (it previously re-ran `table_exists` on every call, twice per assignment-breakdown render).

## [2.7.2] - 2026-06-12

### Changed
- **Recorded feedback is now properly credited in feedback quality.** Audio/video feedback delivered as an assignment feedback-file attachment (no comment text) previously scored as zero coverage and contributed nothing to depth/quality/personalisation — penalising teachers who give rich recorded feedback. It now counts toward coverage and is folded into the depth, quality, and personalisation analysis alongside embedded recordings.
- **Recorded feedback is graded by quantity and size, not a flat floor.** Each recording counts (quantity), and where a file size is available it scales the depth credit as a rough proxy for length; embedded/S3-hosted recordings whose size we can't see get a generous fixed floor. Duration is not available from the recorder, so we are explicit that size is only a proxy.
- **Feedback-quality "How is this determined?" card updated** to describe how recorded feedback is handled and to show the current sub-score weights, so the methodology shown always matches the configuration.

### Added
- **Configurable feedback-quality weights.** Five admin settings (coverage, depth, quality, personalisation, structured grading) let you tune the composite. They are normalised at calculation time, so they need not sum to 100. Defaults match the previous fixed weights (30/20/20/15/15).

## [2.7.1] - 2026-06-12

### Fixed
- **Grading-turnaround metric no longer inflated by late grade edits.** The assign branch of the cohort teaching-presence turnaround ran the clock to `assign_grades.timemodified` (last modification), so editing a grade weeks later stretched the lecturer's average. It now runs to `assign_grades.timecreated` (first grade). The graded forum branch likewise moves to `forum_grades.timecreated` for consistency. Quiz turnaround is unchanged (quizzes are auto-graded; the gradebook row's `timecreated` is bookkeeping, not a lecturer first-grade signal).
- **Academic-integrity holds no longer penalise the lecturer.** When a graded assign item was escalated for an academic-integrity review, the time it spent on hold was counted against the lecturer's turnaround. Where the Unified Grader referral table (`local_unifiedgrader_referral`) is present, a referral that lands after submission and before the grade now pauses the clock at the referral moment (1-stamp model: submission → escalation). Every use is guarded by `table_exists()` and falls back to first-grade when the table is absent, so sites without Unified Grader are unaffected. This expression is kept numerically consistent with the sibling `local_coifish` assign turnaround.

## [2.7.0] - 2026-06-10

### Added
- **`{missedwork}` message placeholder** for intervention messages. When a teacher sends a message from a missed-deadline card, `{missedwork}` is substituted per recipient with that student's own list of past-due assessment names. The messaging dispatcher now supports arbitrary per-recipient placeholders (alongside the existing `{firstname}`).
- **Collapsible recipient list in the intervention dialog.** When a card targets many students, the recipient checkboxes now render in a panel that is collapsed by default, showing just a "N students selected — click to review" header so the rest of the form stays in view. The count tracks live as recipients are de-selected. Single-student and whole-cohort cards are unchanged.

### Fixed
- **Targeted interventions no longer message the whole class.** The cohort cards' recipient JSON was HTML-escaped in PHP and again by the Mustache `{{ }}` tag, so the doubly-encoded value failed `JSON.parse()` in the browser and the dialog silently fell back to "All enrolled students" — sending a targeted message to every enrolled student. This affected every cohort intervention type (isolation, feedback, missed deadlines, engagement, stale, failing, compound). The JSON is now emitted raw and escaped once by the template. *(Security / privacy.)*
- **Stored XSS in the per-student insights log tables.** Log-table cells were rendered with the raw `{{{.}}}` Mustache tag, so a student-set forum discussion name containing markup executed in the teacher's browser. Cells are now HTML-escaped; the one cell that needed emphasis is conveyed by the existing row highlight instead of inline markup. *(Security.)*
- **Separate-groups bypass on the individual student report.** A teacher restricted to their own groups (without `gradereport/coifish:viewallgroups`) could open any student's individual insights by editing the `?userid=` URL parameter, and likewise via the user-profile grade-report hook. Both entry points now enforce the same group scope as the cohort views through a shared helper.
- **Hardened the intervention dispatch endpoint** so a message action can never be sent with an empty recipient list expanding to all enrolled students; only announcements (which post to the forum) fan out to everyone.
- **`{missedwork}` no longer double-encodes** activity names that contain characters like `&` or `<` (the messaging channel applies the single HTML escape).

### Performance
- **Eliminated N+1 query patterns**: the per-student intervention history (was 1 + 2×records, now constant), the coordinator escalation list (per-row user fetch now bulk-loaded), the cross-group comparison (course-wide activity count hoisted out of the per-group loop), and the feedback-metrics scheduled task (per-teacher existence check now bulk-loaded per course).
- **Capped the cohort "at-risk" table render** at the 100 most-at-risk students (sorted most-flags-first) with a "showing X of N" notice, so very large cohorts don't push hundreds of rows into a single page. The at-risk KPI still reflects the true total.

## [2.6.0] - 2026-05-20

### Added
- **Active intervention launchers** — three actions in the intervention dialog now perform the action AND auto-log the intervention in one round trip:
  - *Send personal / group message* dispatches through the institution's configured default messaging channel (Moodle core, SATS Mail, or Local Mail) with one personalised copy per recipient.
  - *Send feedback reminder* uses the same dispatch flow with a feedback-specific template family.
  - *Post course announcement* posts a new discussion to the course's Announcements (News) forum on the cohort's behalf.
  - All four are grouped under a new "Send and log" optgroup at the top of the action dropdown; passive (record-only) action types sit beneath in a "Record only" group.
- **Student-facing message + announcement templates** — nine diagnostic-family templates (`missing`, `engagement`, `stale`, `feedback`, `performance`, `selfreg`, `timing`, `extensions`, `generic`) × `message` and `announcement` variants. The composer pre-fills with warm, personal copy that addresses the student directly — no analytics text, counts, percentages, or research citations leak into the message body. Bodies use `{firstname}` which the dispatcher substitutes per recipient.
- **Unified Grader integration** in the feedback metrics. The teacher feedback-quality task now counts submission comments (`local_unifiedgrader_scomm`), annotations (`local_unifiedgrader_annot`), and per-attempt quiz feedback (`local_unifiedgrader_qfb`) as feedback signals — including for forum, quiz, and BBB activities that have no native feedback table. The student-side feedback-review metric counts the new `\local_unifiedgrader\event\feedback_viewed` event alongside the native `mod_assign` events. All UG queries are gated by the admin's per-activity-type `enable_<modname>` settings AND `table_exists()` so installs without UG are unaffected.
- **Missed-deadline diagnostic** at cohort and per-student level. Counts past-due assessments (assign / quiz / graded forum) that the student hasn't submitted and doesn't hold a user or group override on. Surfaces as a new risk flag in the at-risk pipeline, a sortable "Missed" column on the at-risk table, a `cohort_missed` diagnostic card (triggered at ≥3 students or ≥15% of cohort at normal sensitivity), and a `missed_deadlines` card on per-student insights that lists the activities by name. A companion `cohort_extensions` card flags students with chronic deadline overrides (≥3 user-level extensions at normal sensitivity).
- **Group filters on cohort overview**. Group dropdown now appears whenever a course has any groups defined, regardless of `$course->groupmode` (Moodle's NOGROUPS only disables activity separation; groups can still exist as a tool for tutorial cohorts, marking pools, etc.).
- **Group memberships on the single-student report header** — group badges sit beside the student's name in the teacher view, visible across all sub-views (table, progress, insights).
- **Group column + sortable headers on "Students requiring attention"**. New generic `sortable_table.js` AMD module — any `<table data-sortable="true">` with `<th class="gradetracker-sortable" data-sorttype="text|number">` picks up click-to-sort with stable ordering. Numeric sort honors `data-sortvalue` so percentages and badge labels sort by their underlying value, not their displayed text.

### Changed
- **Withdrawn / suspended enrolments are now excluded from the live report** (group dropdown, user dropdown, summary table, cohort insights, cross-group comparison, coordinator tab, intervention recipient lists, feedback-metrics task). Every `get_enrolled_users()` call passes `$onlyactive=true`. Longitudinal data in `local_coifish` continues to capture snapshots taken while the student was active.
- **Cross-group teacher comparison now respects every configured messaging source.** Previously it queried Moodle core `{messages}` directly, missing teachers who communicate primarily via SATS Mail or Local Mail. Now routes through the existing `query_messaging_source()` helper.
- Engagement-metric denominator in cohort insights, the at-risk modal, intervention snapshots, and `local_coifish` longitudinal snapshots now subtracts optional assignments/quizzes that the category's drop/keep rule discards.

### Fixed
- **Group-filter gating leak**: a teacher without `gradereport/coifish:viewallgroups` who wasn't in any course group was being shown the entire course roster because `get_scoped_groupids()` returned `[]` for both the cap-holder "show everyone" case and the no-cap-no-group "show nobody" case. Added `has_unconstrained_view()` so the caller can distinguish, and `get_scoped_enrolled_users()` now returns an empty set when the viewer has no capability AND no groups.
- The user-dropdown default option now reads "All my students" for group-scoped viewers (was misleadingly fixed to "All participants").
- **Sociogram tooltip on edge nodes** was being clipped by the container's `overflow: hidden`. Tooltip now anchors via `getBoundingClientRect()` (consistent across browsers) and flips horizontally/vertically when it would overflow.
- `fullname()` debug notice (missing `firstnamephonetic`, `lastnamephonetic`, `middlename`, `alternatename`) in the intervention button label, intervention history teacher name, and coordinator escalation list. All three now use `\core_user\fields::for_name()->get_required_fields()`.
- `intervention_action_announcement_posted` lang string was missing — the intervention history view rendered `[[…]]` for any logged announcement.
- `local_satsmail\message_data::__construct()` is private; the dispatcher now uses the `::new($course, $sender)` factory. Same fix applied to the `local_mail` path.
- **Lecturer feedback metric misreporting** when teachers feedback via Unified Grader / multimedia. Several related fixes:
  - **Multimedia feedback now counts.** Voice notes, screencasts, embedded video, and Loom/YouTube/Vimeo/BBB links in feedback text are detected via pattern matching (`<audio>`, `<video>`, `<iframe>`, `.mp3`/`.mp4`/etc) and credited with a full 3/3 quality score and an 80-word floor, since AI text assessment cannot evaluate them.
  - **"Written feedback" relabelled "Feedback coverage"** — the metric now aggregates written *and* multimedia feedback, so the old name was misleading.
  - **Coverage exceeding 100% bug**: `UNION ALL` over assign-submission feedback, editpdf comments, file annotations, gradebook overall-feedback, and UG submission/annotation/quiz signals was double-counting graded items that had feedback in multiple channels. Numerator and denominator are now `UNION`-distinct over `(modname, instanceid, userid)` tuples.
  - **Module-type filter for feedback-relevant activities.** New `get_feedback_relevant_modnames()` filters both numerator and denominator to `assign / forum / quiz / lesson / workshop / bigbluebuttonbn / data`, so auto-graded LTI and SCORM items no longer drag coverage down.
  - **Gradebook overall-feedback signals** (`grade_grades.feedback`) on non-assign items are now harvested for both feedback-quality analysis and signal counting — this is where UG-on-forum feedback lands.
  - **Student feedback-review denominator** broadened to match (same module-type filter), and the event list now includes `\gradereport_user\event\grade_report_viewed` so a student opening their gradebook counts as a feedback view.
  - **Grade-turnaround broadened** to `UNION` across assign / forum / quiz (previously assign only), so courses where grading happens in forums/quizzes report a real turnaround instead of `-`.
  - **BBB session count broadened** — the coordinator-tab BBB count was filtering log rows by `log = 'Create'`, which excluded most BBB activities. Now counts BBB activities unconditionally.
  - **Named-parameter SQL inflation** in `get_ug_nonassign_signals()` — Moodle expands `:name` to positional `?` per occurrence, and a reused `IN()` clause across UNION branches inflated the expected parameter count (`Expected 15, got 8`). Each branch now mints its own IN clause with a unique prefix (`ugtsc`, `ugtan`, `ugmsc`, `ugman`, `ugtqf`).
- **Orphan top-level grade items now display in the student report.** Assessments sitting at course root (not inside a subcategory) — e.g. a standalone final exam — were previously hidden. They now appear as their own cards in both the table view and the progress view, each card showing the item's own name and its course-relative weight (so a 60%-weighted final exam reads as a dedicated 60% card rather than being lumped into a "course-level assessments" wrapper).

## [2.5.2] - 2026-05-19

### Added
- **Group support** in the report and insights tabs. New `gradereport/coifish:viewallgroups` capability controls whether a role can see every group in a course; default ALLOW for editingteacher/manager, unset for non-editing teacher. Teachers without the capability see only the groups they're a member of, and the default "All my groups" selector unions those memberships rather than exposing every enrolled student. `groupid` URL tampering is validated and silently dropped when the viewer isn't entitled to the requested group.
- **Drop-the-lowest / keep-the-highest awareness** across the report.
  - Category aggregation metadata (`droplow`, `keephigh`) is now displayed alongside the category weight in both the table view and the progress chart.
  - Per-category running totals, the progress chart, best-possible, goal-target bisection, the bulk running-average column in the teacher summary, and the streak/trend/milestones diagnostics all skip items the category will discard.
  - The "X of Y graded" ring on each category bar now reflects the effective expected count after drop/keep, so optional assignments no longer make completion look incomplete.
- **Effective-now clamping for concluded courses** — new `report::effective_now()` returns `min(time(), $course->enddate)` when the course has ended. Wired into staleness/days-inactive diagnostics, cohort flags, weeks-enrolled anchors, the 30-day activity-balance window, and the 365-day collaboration lookback. Intervention snapshots in `log_intervention.php` clamp the same way. Closed courses no longer drift further into "X days absent" territory.
- **Drop/keep-aware engagement denominator** — new `report::get_expected_activity_count()` excludes optional assignments/quizzes from the engagement metric in cohort insights, the at-risk modal, intervention snapshots, and local_coifish longitudinal snapshots.

### Fixed
- Teacher summary "running average" column was computing a flat weighted mean across all grade items; now walks the category tree per-student and honors drop/keep.
- Pass-streak / trend / milestones diagnostics no longer treat would-be-dropped assignments as missed work.
- install.xml now declares the XMLDB schema namespace (resolves `core\db\plugin_checks_test::test_db_install_file` failure).

## [2.4.2] - 2026-04-09

### Changed
- **Social presence metric rewritten** — Now a multi-signal composite: forum breadth (60%) and volume (40%) for forum engagement, plus BigBlueButton attendance (20%), collaborative activities (15%), and peer messaging (15%). Weights redistribute when BBB is not installed.
- **Group-aware forum metrics** — Forum group modes (separate groups, visible groups) are now respected. Students in separate groups are only measured against discussions visible to them, preventing artificial deflation of social presence scores.
- **Running average in summary table** — New column showing weighted running average based on graded items only, alongside the existing marks achieved percentage.
- **Running averages in cohort analytics** — Risk quadrant, sociogram, grade distribution, and all cohort insights now use running averages instead of marks achieved, giving a realistic picture early in a course.
- All social presence calculations aligned across the plugin: student widget, cohort cards, cross-group comparison, cross-teacher comparison, compound risk detection, risk quadrant engagement index, and intervention snapshots all use the same composite methodology.
- Updated diagnostic text, methodology descriptions, and prescriptive recommendations to reflect multi-signal social presence composite.

## [2.4.1] - 2026-04-08

### Changed
- Repository renamed to `moodle-gradereport_coifish` following Moodle plugin naming convention (#1).
- Replaced `PARAM_RAW_TRIMMED` with `PARAM_ALPHANUMEXT` in course settings form for security (#4).
- Added Moodle boilerplate headers to `styles.css` and template files (#5).
- Moved inline stylesheets from setting templates to `styles.css` (#8).
- Hard-coded JavaScript strings replaced with localised strings via data attributes and lang API (#6).
- Replaced `innerHTML` in sociogram tooltip with safe DOM construction (#9).
- Added time bounds (365-day lookback) to logstore queries in intervention snapshot capture (#2).
- Full privacy provider implementation with metadata for intervention and feedback tables, export and delete support (#3).
- Course settings page converted from PHP echo blocks to Mustache template with renderable class (#7).

## [2.4.1] - 2026-04-02

### Changed
- Replaced inaccurate research citations: Dawson (2006) four-category claim removed, Macfadyen & Dawson r=.95 corrected to 2010 paper, Yorke (2003) replaced with Muljana & Luo (2019), Bawa (2016) attrition statistic softened.
- Longitudinal profile integration with local_coifish: early warning section on cohort insights, student profile on insights tab.
- Course-level toggle for longitudinal profiles in report settings.

### Fixed
- Capability lang string casing: "View COIfish user report" corrected to "View CoIFish user report".
- Feedback loop widget lang key when no graded assignments exist.

## [2.4.0] - 2026-03-31

### Added
- **Intervention tracking system** — Teachers can record interventions directly from diagnostic insight cards, closing the analytics loop identified in LAK research (Clow, 2012; Wise, 2014).
  - Low-friction "Log intervention" button on every student-level and cohort-level diagnostic card.
  - Pre-populated modal with diagnostic context, student selection (checkboxes for cohort interventions), preset action types, and optional notes.
  - Context-sensitive action options: individual interventions offer personal messaging, meetings, peer pairing, study plans, and referrals; cohort interventions offer group messaging, discussion prompts, activity restructuring, and resource provision.
  - Metric snapshots captured server-side at intervention time (grade, engagement, social presence, feedback review, days inactive).
  - AJAX submission via Moodle external function with capability check (`gradereport/coifish:intervene`).
- **Intervention outcome evaluation** — Scheduled task (daily at 2:30 AM) compares current student metrics to intervention snapshots at configurable follow-up intervals (7, 14, 28, 60, 90 days).
  - Outcome classification (improved, stable, declined) weighted by the diagnostic type that triggered the intervention.
  - Follow-up schedule configured via multi-checkbox setting (no comma-separated values).
- **Intervention history timeline** — Visible on the student insights tab showing past interventions with date, teacher, action, outcome badge, and snapshot-vs-current metric comparison.
- **Coordinator intervention analytics** — New section on the coordinator tab with summary cards (total interventions, improved/stable/declined percentages), effectiveness by diagnostic type, and an escalation list for students with 3+ interventions and no improvement.
- **Insights tab course-level override** — Admins can enable or disable the Insights tab per course, overriding the site-level default.
- New capability `gradereport/coifish:intervene` for teachers and managers.
- Three new database tables for intervention records, per-student snapshots, and follow-up outcomes.

### Fixed
- Feedback loop widget showing raw lang key when no graded assignments exist.
- Student insights view not respecting the site-level Insights tab toggle.
- Course-level insights override not saving due to `PARAM_ALPHA` stripping numeric values.

## [2.2.0] - 2026-03-30

### Added
- **Feedback quality dimension** — New 9th dimension in the coordinator engagement composite, measuring feedback coverage, depth (word count), qualitative indicators (dialogic, actionable, substantive markers), personalisation (uniqueness), and structured grading (rubric/marking guide usage). Grounded in Hattie & Timperley (2007), Nicol & Macfarlane-Dick (2006), and Boud & Molloy (2013).
- **Scheduled task** — Daily pre-computation of feedback quality metrics (default 2:00 AM) with database cache table, avoiding expensive text analysis at page load.
- **Configurable grading turnaround** — Target and maximum day sliders replace the hardcoded 0-day/7-day formula, allowing institutions to set realistic benchmarks.
- **Content updates toggle** — Disable the content updates dimension when curriculum design is handled by a separate team.
- **Messaging sources multi-select** — Admins can select which messaging tools to monitor (Moodle core, local_satsmail, etc.). Detected automatically from installed plugins.
- **Insights tab toggle** — Site-level setting to show or hide the Insights tab on the teacher summary view.
- **Percentile visibility threshold** — Slider to only show the class standing widget to students in the top N percent (default: top third).
- **Cross-teacher comparison on coordinator tab** — Moved from the cohort insights view to the coordinator tab where it belongs.
- **Per-group teacher engagement metrics** — Cross-group comparison now shows the teacher's own forum posts, messages, grading turnaround, and feedback coverage per group.
- **Engagement correlation diagnostics** — When groups differ in performance, diagnostics now probe whether the teacher's engagement also differs, surfacing correlations between facilitation effort and student outcomes.
- Prescriptive recommendations for low feedback coverage and generic (copy-pasted) feedback.

### Changed
- Coordinator composite weights rebalanced for 9 dimensions: grading 15%, feedback quality 15%, forum 13%, insights 12%, monitoring 10%, content 10%, messaging 9%, BBB 8%, active days 8%.
- Cross-group comparison scoped to the current teacher's groups (falls back to all groups if teacher is not in any).
- CoI level boundary setting descriptions shortened for slider UI.
- Unachievable goal thresholds (e.g. distinction) are now hidden entirely instead of showing "no longer possible".
- Student insights view and CoI widgets centred to match the cohort view layout.

## [2.1.0] - 2026-03-28

### Added
- **Coordinator tab** — New third tab for programme coordinators and curriculum designers with teacher engagement analytics.
  - Composite engagement score across eight dimensions: insights usage, grading turnaround, forum activity, BigBlueButton sessions, grade monitoring, content updates, messaging responsiveness, and active days.
  - Summary cards (facilitator count, average score, low/high engagement counts).
  - Prescriptive recommendations for low engagement, unused insights, slow grading, and inactive facilitators.
  - Stacked bar chart showing weighted engagement breakdown per teacher.
  - Methodology modal with full indicator descriptions, weights, benchmarks, and research citations.
  - New capability `gradereport/coifish:viewcoordinator` (manager archetype) and `coordinator_enabled` site setting.
- **S3 risk quadrant scatter graph** — Chart.js scatter plot of engagement vs. grade with four colour-coded quadrants (Essa & Ayad, 2012).
- **Forum sociogram** — SVG force-directed graph of student reply networks, nodes coloured by grade band.
- **Enriched self-regulation widget** — Composite score combining four indicators: progress monitoring (40%), feedback utilisation (25%), resource revisiting (20%), and planning behaviour (15%), based on Zimmerman's SRL framework.
- Self-regulation "How is this calculated?" modal with per-indicator cards, weights, sparkline, and research citations.
- Site-level toggles for risk quadrant and sociogram visualisations.
- Log data tables in insight detail modals (cards 4–8) showing recent relevant events.

### Changed
- Renamed plugin from `gradereport_gamified` to `gradereport_coifish`.
- Plugin display name changed to "CoIFish".
- Self-regulation insight card now references composite score instead of grade-check frequency alone.
- Self-regulation prescription updated to recommend all four SRL habits, not just grade checking.

## [2.0.0] - 2026-03-27

### Added
- **Cohort insights view** — Teacher-facing diagnostic and prescriptive analytics dashboard with per-student insight cards.
- **Community of Inquiry (CoI) widgets** — Social presence (community engagement, peer connection), cognitive presence (learning depth), and teaching presence (feedback loop) indicators with configurable level boundaries.
- **Consistency tracker widget** — Measures submission timing regularity.
- **Self-regulation widget** — Grade report view frequency tracking with sparkline.
- **Early bird widget** — Submission timing analysis relative to due dates.
- Grade distribution histogram with threshold markers.
- Cohort diagnostic sensitivity setting (low/normal/high).
- Stale activity threshold setting.
- Per-student detail modals with metrics, thresholds, methodology, rationale, and log data.

## [1.4.0] - 2026-03-26

### Added
- Feedback engagement widget — tracks how much graded feedback each student has reviewed, with completion ring and expandable per-assignment checklist linking to each assignment.
- Feedback milestones — "First feedback reviewed" and "Feedback champion" badges added to the milestones widget.
- Widget position setting (site and course level) — choose whether goals and gamification widgets appear above or below the category grade bars.
- Default view setting now uses a generic cascade helper (`resolve_setting`) for both site and course overrides.
- Running total indicators on the progress view — when the running total toggle is on, an animated blue marker and percentage label appear on the course total bar and each category bar showing the graded-only mark.
- Running total legend entry in the threshold legend strip.

### Changed
- "Display widgets" toggle replaces the old "Preview" button — label, icon, and logic corrected so toggling on makes widgets visible to students.
- Removed chart view entirely — pie chart was not providing useful information.
- Renamed plugin from `gradereport_gradetracker` to `gradereport_gamified` ("Gamified User Report").
- Renamed "Gamification Settings" to "Report Settings" throughout.
- Progress view restructured with Mustache partials (`progress_goals_widgets`, `progress_category_bars`) to support configurable widget position without template duplication.
- Course total bar moved to the top of the progress view for prominence.
- Threshold markers now use distinct colours (pass=green, merit=blue, distinction=gold) with letter labels.
- Category bars simplified to single-fill bars representing overall category percentage.

### Fixed
- Threshold markers and category bars no longer overflow into adjacent categories.
- Feedback widget ring now animates correctly (was outside the JS init scope).
- Bootstrap tooltips now initialise across the full progress view, not just the container.
- CSS class references updated to match renamed plugin, restoring weight badges and all scoped styles.

## [1.3.0] - 2026-03-25

### Added
- Gamification widget system with six widgets: overall percentile, nearest neighbours, improvement rank, personal trend sparkline, streak tracker, and milestone badges.
- Course-level gamification settings page — teachers can enable/disable widgets per course and override site defaults.
- Teacher preview mode — preview gamification widgets from a student's perspective before exposing them to students.
- Site-level admin settings for per-widget toggles and minimum enrolment threshold for competitive widgets.
- Competitive widgets (overall, neighbours, improvement) require minimum enrolment to protect student anonymity.
- Personal widgets (trend, streak, milestones) are always available regardless of cohort size.

## [1.2.0] - 2026-03-25

### Added
- Progress view — stacked horizontal bars for each grade category showing graded vs ungraded segments.
- Grade threshold markers (pass, merit, distinction) displayed on progress bars with configurable site-level settings.
- Best possible grade indicator on the course total bar.
- Completion rings showing graded/total item counts per category.
- Goal planner — calculates the average score needed on remaining assessments to reach each threshold.
- Animated bar fills and percentage counters on the progress view.

### Changed
- Expanded threshold marker hover targets for easier interaction.

## [1.1.0] - 2026-03-24

### Added
- Running total toggle — shows course mark based only on graded work so far.
- Help tooltips on course total and running total labels.
- Late submission and extension badge display (previously dead code).
- Toggle switches styled as form-switch controls with AMD-based event handling.

### Fixed
- Dead code in `process_grade_item()` — two return statements prevented late/extension badges from appearing.
- Duplicate "Course total" row when uncategorised items existed alongside real categories.
- Grade max values no longer show a redundant "(100.00%)" percentage.

### Changed
- Removed the item weight column from category tables — category weight badges on headers are sufficient.
- Suppressed the virtual "Course" catch-all section when real categories are present.

## [1.0.0] - 2026-03-20

### Added
- Initial release.
- Category-based grade overview with weight badges.
- Contribution column showing each item's impact on the course total.
- Pie chart view with drill-down into categories.
- Hidden item toggle for teachers with `moodle/grade:viewhidden` capability.
- Teacher summary view with student list and course totals.
- Group filtering support.
- Student list filtered by `moodle/course:isincompletionreports` capability.
