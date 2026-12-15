=== SoroushTechCraft Exam ===
Contributors: soroushtechcraft
Tags: exam, quiz, education, online-test, icdl
Requires at least: 6.2
Requires PHP: 8.2
Stable tag: 0.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Branded online examination tools for educational WordPress websites. Powered by SoroushTechCraft.

== Description ==

Create and publish exams using the SCT Exams post type. Every published exam has an individual page under /online-exams/. Use [sct_exam_catalog] to display a filterable exam directory and [sct_exam id="123"] to embed one exam. Version 0.6.0 seeds an unpublished ICDL sample exam containing 40 questions. The visual question-bank editor supports adding, editing, removing and reordering questions, advanced JSON editing, and per-exam duration settings.

Each exam duration is configurable from 1 to 240 minutes and enforced by the server. The plugin includes a responsive black-and-emerald interface, nonce-protected submissions, server-side answer scoring, server-enforced exam deadlines, persistent attempt reports, and visible SoroushTechCraft attribution.

This is an early development release. It is not security-certified or approved for production use with sensitive student data. Rate limiting, privacy/retention controls, full accessibility review, and broader automated security tests remain outstanding.

== Installation ==

1. Install and activate SoroushTechCraft Exam on a disposable staging WordPress site.
2. Open SCT Exams and edit the draft named "ICDL Sample Exam · 40 Questions".
3. Add, edit, remove or reorder questions. Set the duration between 1 and 240 minutes.
4. Publish the exam to create its own page under /online-exams/.
5. To create a directory page, add [sct_exam_catalog] to a WordPress page.
6. To embed one exam in a page or post, add [sct_exam id="123"] with its actual exam ID. In Elementor, use the Shortcode widget.

== Frequently Asked Questions ==

= How do I show an exam directory on a page? =
Create a WordPress page and add [sct_exam_catalog].

= Does each exam have its own page? =
Yes. Publishing an exam creates its public single page under /online-exams/.

= Can I embed an exam in a post or page? =
Yes. Add [sct_exam id="123"] in a Shortcode block or Elementor Shortcode widget.

= How do I manage questions and time? =
Open an exam under SCT Exams. Use the visual question-bank controls and the Duration (minutes) setting.

= Does the plugin send data to an external server? =
No. The current version has no outbound network calls or hidden telemetry.

== Changelog ==

= 0.6.0 =
* Remove source labels and source URLs from the question editor, stored sample bank and exam display.
* Update sample exam seed to create a clean 40-question draft.
* Document standalone exam pages, catalog pages and shortcode embedding.

= 0.5.0 =
* Seed a draft ICDL sample exam with 40 questions.
* Visual question-bank editor: add, edit, delete and reorder questions.
* Advanced JSON editing and per-exam duration control (1–240 minutes).

= 0.3.0 =
* Seed a draft ICDL practice exam with 15 original sample questions.
* Add visual question editor and JSON editing.
* Add per-exam duration settings.

= 0.2.0 =
* Persistent exam-attempt storage and administrator attempt report.
* Unpredictable per-attempt token and server-enforced expiration.
* Saved answers, score, result token and detailed post-submission review.
* Automatic browser submission when the countdown reaches zero.

= 0.1.1 =
* Initial WordPress-native exam post type and editor JSON question bank.
* Shortcode-based responsive exam presentation.
* Nonce-protected form submissions and server-side scoring.
* Visible SoroushTechCraft attribution.
