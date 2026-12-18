=== SoroushTechCraft Exam ===
Contributors: soroushtechcraft
Tags: exam, quiz, education, online-test, icdl
Requires at least: 6.2
Requires PHP: 8.2
Stable tag: 0.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

WordPress online exam manager with an 80-question ICDL-oriented sample bank and configurable question count per attempt.

== Description ==

The bundled sample bank contains 80 questions. Each attempt randomly selects a configurable subset (40 by default). Users can finish early and see their current score. Participant names are optional; no registration or student ID is required. Administrators can edit a participant name and management label for each attempt and bulk-delete selected attempt records.

Version 0.10.0 adds CSV export, admin analytics, per-exam pass thresholds, printable certificates and opt-in leaderboards. Version 0.9.1 requires explicit start confirmation, displays one question at a time, checks each answer on the server and reveals feedback immediately after selection. The server enforces sequential progression and stores the current question and answers. Users can resume an in-progress attempt after a page refresh and retry after completion.

The progress counter reflects the selected questions in the attempt, not the full question bank. The result heading is centered. The result includes a pie chart for correct, incorrect and unanswered questions, plus percentages with and without negative marking. The negative-marking rule deducts 1/(number of options - 1) for each incorrect answer; unanswered questions are not penalized. Persian exam UI is right-to-left.

Educational references (book titles, authors, levels and past vocational exams) remain visible without third-party source URLs or website promotion.

== Installation ==

1. Install and activate on a staging WordPress site.
2. Open SCT Exams and edit the ICDL sample exam.
3. Edit questions, references and duration.
4. Publish the exam. A real WordPress page is created automatically.
5. Visit /online-exams/ for the catalog.
6. Use [sct_exam id="123"] in any post/page or Elementor Shortcode widget.

== Changelog ==

= 0.10.0 =
* Add administrator-only CSV export with spreadsheet-formula injection mitigation.
* Add per-exam performance analytics dashboard.
* Add configurable pass threshold and result status.
* Add printable result certificate (browser print / Save as PDF).
* Add opt-in public leaderboard shortcode; public names remain hidden unless explicitly enabled per exam.

= 0.9.1 =
* Fixed per-attempt question counter.
* Added optional participant names and admin-editable labels without registration or student IDs.
* Centered the completion heading on the result screen.


= 0.9.1 =
* Require explicit start confirmation and start the timer only after confirmation.
* Add server-checked one-question-at-a-time progression and immediate feedback.
* Add resumable attempts and retry support.
* Add a pie chart and scores with and without negative marking.
* Apply RTL Persian layout.

= 0.7.0 =
* Create real child WordPress pages for published exams and an exam catalog parent page.
* Repair rewrite-rule activation/upgrade handling.
* Keep the shortcode usable in ordinary posts and pages.
* Preserve per-question educational reference labels without external URLs.

== Upgrade Notice ==

0.9.1 changes the exam interaction flow and database schema. Test on staging before production deployment.
