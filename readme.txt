=== SoroushTechCraft Exam ===
Contributors: soroushtechcraft
Tags: exam, quiz, education, online-test, icdl
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 8.2
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Branded online examination tools for educational WordPress websites. Powered by SoroushTechCraft.

== Description ==

Create and publish an exam using the SCT Exams post type. Add questions through the editor's JSON settings panel and display the exam with [sct_exam id="123"].

The plugin includes a responsive black-and-emerald interface, nonce-protected submissions, server-side answer scoring, and visible SoroushTechCraft attribution.

This is an early development release. It is not yet recommended for production use with real student data. Server-enforced timing, durable attempt history, rate limiting, full accessibility review, and broader automated security tests are still under development.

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
Not yet. The current timer is a user-interface countdown only. Do not treat it as an anti-cheating or server-side time control.

== Changelog ==

= 0.1.1 =
* Initial WordPress-native exam post type and editor JSON question bank.
* Shortcode-based responsive exam presentation.
* Nonce-protected form submissions and server-side scoring.
* Source labels and source links.
* Visible SoroushTechCraft attribution.
