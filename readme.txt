=== SoroushTechCraft Exam ===
Contributors: soroushtechcraft
Tags: exam, quiz, education, online-test, icdl
Requires at least: 6.2
Requires PHP: 8.2
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Branded online examination tools for educational WordPress websites. Powered by SoroushTechCraft.

== Description ==

Create and publish exams using the SCT Exams post type and [sct_exam id="123"] shortcode. Version 0.3.0 adds a visual question-bank editor with add, edit, delete and reorder controls, advanced JSON editing and per-exam duration settings.

On activation, the plugin seeds one unpublished ICDL sample exam with 15 original practice questions written by SoroushTechCraft. The sample exam is a draft so administrators can review and customize the questions before publishing. The questions are not represented as copied official exam-bank content.

The plugin includes a responsive black-and-emerald interface, nonce-protected submissions, server-side answer scoring, server-enforced exam deadlines, persistent attempt reports, and visible SoroushTechCraft attribution.

This is an early development release. It is not security-certified or approved for production use with sensitive student data. Rate limiting, privacy/retention controls, full accessibility review, and broader automated security tests remain outstanding.

== Installation ==

1. Install and activate SoroushTechCraft Exam in a disposable staging WordPress site.
2. Open SCT Exams and edit the draft named "ICDL Sample Exam · SoroushTechCraft".
3. Add, edit, delete or reorder questions. Set the duration between 1 and 240 minutes.
4. Review the content and publish the exam.
5. Place [sct_exam id="123"] on a page, replacing 123 with the exam ID.

== Frequently Asked Questions ==

= How do I manage questions? =
Open an exam under SCT Exams. Use the visual question-bank controls to add, edit, remove or reorder questions. The advanced JSON editor is also available for bulk changes.

= How do I change the exam time? =
Edit the Duration (minutes) setting in the exam editor. The server enforces the selected duration; the browser countdown is only a display.

= Is an ICDL sample exam included? =
Yes. Activation creates an unpublished sample exam containing 15 original ICDL-topic practice questions. Review and adapt it before publishing.

= Does the plugin send data to an external server? =
No. The current version has no outbound network calls or hidden telemetry.

== Changelog ==

= 0.3.0 =
* Seed a draft ICDL practice exam with 15 original sample questions.
* Visual question-bank editor: add, edit, delete and reorder questions.
* Advanced JSON editing and per-exam duration control (1–240 minutes).
* Admin editor assets and updated documentation.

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
