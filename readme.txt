=== SoroushTechCraft Exam ===
Contributors: soroushtechcraft
Tags: exam, quiz, education, online-test, icdl
Requires at least: 6.2
Requires PHP: 8.2
Stable tag: 0.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

WordPress online exam manager with a 40-question ICDL sample bank.

== Description ==

Version 0.7.0 creates a real WordPress page whenever an exam is published. Each exam page is nested under /online-exams/, whose parent page displays the exam catalog. Use [sct_exam_catalog] for the catalog and [sct_exam id="123"] to embed a published exam in any post or page.

The sample bank contains 40 questions with educational reference labels such as book title/author, book level, or past vocational exams. These are plain bibliographic labels only: the plugin does not add third-party source URLs or promote an external website. The visual editor supports question, options, correct answer, explanation and question reference. Duration is configurable from 1 to 240 minutes and enforced server-side.

== Installation ==

1. Install and activate on a staging WordPress site.
2. Open SCT Exams and edit the ICDL sample exam.
3. Edit questions, question references and duration.
4. Publish the exam. A real WordPress page is created automatically.
5. Visit /online-exams/ for the catalog.
6. Use [sct_exam id="123"] in any post/page or Elementor Shortcode widget.

== Frequently Asked Questions ==

= Does publishing create a real WordPress page? =
Yes. The page is created under the Online Exams parent page.

= How do I show the exam catalog? =
Use [sct_exam_catalog].

= Can I embed an exam in an ordinary post or page? =
Yes. Use [sct_exam id="123"] with a published exam ID.

= Are external source links included? =
No. Only educational book/exam reference labels are retained; there are no third-party URLs.

== Changelog ==

= 0.7.0 =
* Create real child WordPress pages for published exams and an exam catalog parent page.
* Repair rewrite-rule activation/upgrade handling.
* Keep the shortcode usable in ordinary posts and pages.
* Preserve per-question educational reference labels without external URLs.

= 0.6.0 =
* Removed third-party source links and source metadata.

= 0.5.0 =
* Seed a draft ICDL sample exam with 40 questions.
* Visual question-bank editor and per-exam duration control.

== Upgrade Notice ==

0.7.0 changes the public exam delivery model. Test on staging before production deployment.
