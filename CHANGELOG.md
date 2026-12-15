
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
