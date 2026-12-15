=== SoroushTechCraft Exam ===
Contributors: soroushtechcraft
Tags: exam, quiz, education, online-test, icdl
Requires at least: 6.2
Requires PHP: 8.2
Stable tag: 0.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Branded online examination tools for educational WordPress websites. Powered by SoroushTechCraft.

== Description ==

Create and publish exams using the SCT Exams post type. Published exams have individual pages under /online-exams/. Use [sct_exam_catalog] to display a filterable exam directory and [sct_exam id="123"] to embed one exam. Version 0.5.0 seeds an unpublished ICDL sample exam containing 40 questions. The visual question-bank editor supports adding, editing, removing and reordering questions, advanced JSON editing, and per-exam duration settings.

Each exam duration is configurable from 1 to 240 minutes and enforced by the server. The sample bank includes source labels and a reference URL. Verify redistribution rights for the referenced material and third-party sources before public use; attribution alone does not grant a license.

The plugin includes a responsive black-and-emerald interface, nonce-protected submissions, server-side answer scoring, server-enforced exam deadlines, persistent attempt reports, and visible SoroushTechCraft attribution.

This is an early development release. It is not security-certified or approved for production use with sensitive student data. Rate limiting, privacy/retention controls, full accessibility review, and broader automated security tests remain outstanding.

== Installation ==

1. Install and activate SoroushTechCraft Exam in a disposable staging WordPress site.
2. Open SCT Exams and edit the draft named "ICDL Sample Exam · 40 Questions · SoroushTechCraft".
3. Add, edit, remove or reorder questions. Set the duration between 1 and 240 minutes.
4. Review the content and verify reuse rights before publishing.
5. Place [sct_exam id="123"] on a page, replacing 123 with the exam ID.

== Frequently Asked Questions ==

= How do I show an exam directory on a page? =
Create a WordPress page and add [sct_exam_catalog]. Published exams appear as cards; category filters are shown when categories have been assigned.

= Does each exam have its own page? =
Yes. Publishing an exam creates its public single page under /online-exams/. The page automatically renders the exam interface.

= How do I manage questions? =
Open an exam under SCT Exams. Use the visual question-bank controls to add, edit, remove or reorder questions. The advanced JSON editor is also available for bulk changes.

= How do I change the exam time? =
Edit the Duration (minutes) setting in the exam editor. The server enforces the selected duration; the browser countdown is only a display.

= Is an ICDL sample exam included? =
Yes. Activation seeds an unpublished sample exam containing 40 questions with source labels and a reference link. Review content and reuse rights before publishing.

= Does the plugin send data to an external server? =
No. The current version has no outbound network calls or hidden telemetry.

== Changelog ==

= 0.5.0 =
* Seed a draft ICDL sample exam with 40 questions.
* Keep source labels and reference URL on bundled questions.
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
* Source labels and source links.
* Visible SoroushTechCraft attribution.
