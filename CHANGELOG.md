# Changelog

## 0.9.1
- Corrected the per-attempt progress counter to use the randomized selected question set rather than the full question bank.
- Made participant display names optional; no account, registration or student identifier is required.
- Added administrator-editable participant names and labels for each individual attempt, protected by capability checks and per-attempt nonces.
- Centered the final exam-completion heading above the score cards and chart.

## 0.9.0
- Compact question cards, reduced option spacing and typography, and added a bounded scroll area for long question/option content.
- Expanded the bundled ICDL-oriented question bank from 40 to 80 items; each attempt randomly selects the configured number (default 40) and shuffles its order. The selected order is persisted server-side for refresh/resume consistency.
- Added a per-exam questions-per-attempt setting.
- Added a user-controlled early finish action; the server immediately scores answered and unanswered items and displays the current result.
- Added an administrator-only bulk deletion workflow for selected attempt records, protected by capability checks and a nonce.
- Added a one-time sample-bank migration that updates an unchanged draft seed while preserving edited or published exam content.

## 0.8.0
- Require an explicit user confirmation before creating an attempt or starting the server-side timer.
- Render one question at a time; the server enforces sequential progression and rejects attempts to answer or revisit an earlier question.
- Reveal correctness and feedback only after the selected answer is submitted to the server.
- Persist the current question and answers so a page refresh can resume the active attempt.
- Add a retry flow while preserving completed attempts in the database.
- Show a pie chart for correct, incorrect and unanswered questions, plus percentages with and without negative marking.
- Apply a documented negative-marking rule: each incorrect answer deducts 1/(number of options - 1); unanswered questions carry no penalty.
- Apply full RTL layout for Persian exam content and controls.
- Add a database migration for the current-question index.

## 0.7.0
- Publishing an exam creates a real WordPress child page under `/online-exams/`.
- Repair rewrite-rule flushing during activation and version upgrades.
- Keep exam shortcodes usable in ordinary posts and pages.
- Preserve educational question references (books/authors/levels/past vocational exams) without third-party URLs or promotion.

## 0.5.0 — 2026-12-15
- Publish individual exam pages under `/online-exams/`; the exam interface renders automatically on each page.
- Add `[sct_exam_catalog]` for a responsive, filterable public exam directory.
- Add hierarchical exam categories with public category filters.
- Keep `[sct_exam id="123"]` available for embedding a single exam in Elementor or any page.

## 0.4.0 — 2026-12-15
- Seed a draft ICDL sample exam with exactly 40 questions.
- Preserve per-question source labels and the reference page URL.
- Keep visual question editing (add/edit/delete/reorder), JSON mode and editable 1–240 minute server-enforced duration.
- Use a new seed marker so installations upgrading from 0.3.0 receive a separate 40-question draft without overwriting their existing 15-question exam.

## 0.3.0 — 2026-12-15
- Seed a draft ICDL practice exam with 15 original sample questions.
- Add visual question editor with add/edit/delete/reorder controls and JSON mode.
- Keep per-exam duration editable from 1 to 240 minutes and enforce it server-side.
