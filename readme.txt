=== SoroushTechCraft Exam ===
Contributors: soroushtechcraft
Tags: exam, quiz, education, online-test, icdl
Requires at least: 6.2
Requires PHP: 8.2
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Branded online examination tools for educational WordPress websites. Powered by SoroushTechCraft.

== Description ==

Create and publish an exam using the SCT Exams post type. Add questions through the editor's JSON settings panel and display the exam with [sct_exam id="123"].

The plugin includes a responsive black-and-emerald interface, nonce-protected submissions, server-side answer scoring, and visible SoroushTechCraft attribution.

This is an early development release. It now stores exam attempts in a dedicated WordPress database table, validates the attempt token and deadline on the server, records scores and answers, and provides an administrator attempts report. It is not yet security-certified or approved for production use with sensitive student data; rate limiting, privacy/retention controls, full accessibility review, and broader automated security tests remain outstanding.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/.
2. Activate SoroushTechCraft Exam in the WordPress Plugins screen.
3. Create an exam under SCT Exams.
4. Add question data in the Questions JSON field.
5. Publish the exam and place [sct_exam id="123"] on a page.

== Frequently Asked Questions ==

= How do I add an exam? =
Create a new item under SCT Exams, add a title, configure the duration and paste a JSON question package into the Questions JSON field.

= Does the plugin send data to an external server? =
No. The current version has no outbound network calls or hidden telemetry.

= Is the timer enforced by the server? =
Yes. The deadline is stored when an attempt starts and checked again when the submission reaches the server. The browser countdown is only a convenience; server validation is authoritative.

== Changelog ==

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
