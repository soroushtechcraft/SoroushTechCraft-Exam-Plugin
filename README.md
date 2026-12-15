# SoroushTechCraft Exam Plugin

[فارسی](#فارسی) · [English](#english) · [Русский](#русский)

## فارسی

افزونه آزمون آنلاین وردپرس با بانک سؤال قابل مدیریت و هویت بصری SoroushTechCraft.

### امکانات نسخه 0.5.0
- ایجاد خودکار یک آزمون نمونه ICDL با **۴۰ سؤال** به‌صورت پیش‌نویس.
- بانک سؤال دیداری: افزودن، ویرایش، حذف و جابه‌جایی سؤال‌ها؛ ویرایش گزینه‌ها، پاسخ صحیح، توضیح و منبع.
- ویرایش پیشرفته JSON برای انتقال یا ویرایش گروهی سؤال‌ها.
- تنظیم زمان هر آزمون از ۱ تا ۲۴۰ دقیقه؛ مهلت در سمت سرور اعمال می‌شود.
- گزارش تلاش‌ها، نمره‌دهی سمت سرور و مرور پاسخ‌ها پس از آزمون.
- نمایش خودکار هر آزمون در نشانی اختصاصی آن (`/online-exams/نام-آزمون/`).
- فهرست آزمون‌ها با `[sct_exam_catalog]` و دسته‌بندی قابل فیلتر.
- شورت‌کد آزمون تکی: `[sct_exam id="123"]`.

### شروع سریع
1. افزونه را در یک محیط آزمایشی وردپرس نصب و فعال کنید.
2. از مسیر **SCT Exams** آزمون پیش‌نویس **ICDL Sample Exam · 40 Questions · SoroushTechCraft** را باز کنید.
3. هر یک از ۴۰ سؤال را از ویرایشگر دیداری تغییر دهید، حذف کنید، جابه‌جا کنید یا سؤال جدید اضافه کنید.
4. زمان آزمون را در فیلد **Duration (minutes)** تغییر دهید؛ مقدار مجاز ۱ تا ۲۴۰ دقیقه است.
5. آزمون را منتشر کنید؛ صفحه اختصاصی آن به‌صورت خودکار ساخته می‌شود. برای ساخت صفحه فهرست، یک برگه بسازید و `[sct_exam_catalog]` را در آن قرار دهید.

بانک نمونه ۴۰ سؤالی از فایل مجموعه سؤال موجود در مخزن پروژه تهیه شده و برای هر سؤال برچسب منبع و پیوند صفحه مرجع درج شده است. پیش از انتشار عمومی، مجوز بازنشر محتوای مرجع و منابع ثالث را در حوزه قضایی و نوع استفاده خود بررسی کنید. وجود پیوند منبع به‌تنهایی مجوز بازنشر ایجاد نمی‌کند.

**وضعیت:** نسخه آزمایشی؛ پیش از استفاده عملیاتی، تست یکپارچه وردپرس، بررسی حریم خصوصی، محدودسازی سوءاستفاده و ممیزی امنیتی مستقل لازم است. روی سایت اصلی نصب نکنید تا این مراحل کامل شوند.

## English

Version 0.5.0 automatically seeds an unpublished ICDL sample exam with **40 questions**. The visual question bank supports adding, editing, deleting and reordering questions, editing options/answer/explanation/source, and advanced JSON editing. Each exam has an editable server-enforced duration from 1 to 240 minutes. Published exams have individual URLs under `/online-exams/`. Add `[sct_exam_catalog]` to a WordPress page to render a filterable exam directory; `[sct_exam id="123"]` embeds a single exam.

The bundled 40-question sample includes source labels and a reference URL. Verify redistribution rights for the referenced material and third-party sources before public use; attribution alone does not grant a license.

## Русский

Версия 0.5.0 автоматически создаёт черновик демонстрационного экзамена ICDL с **40 вопросами**. Визуальный редактор позволяет добавлять, изменять, удалять и перемещать вопросы, редактировать варианты ответов, правильный ответ, пояснение и источник. Продолжительность каждого экзамена настраивается от 1 до 240 минут и проверяется на сервере. Опубликованные экзамены получают отдельные страницы, а каталог можно вывести шорткодом `[sct_exam_catalog]`.

Вопросы снабжены обозначениями источников и ссылкой на исходную страницу. Перед публичным распространением проверьте права на повторное использование материалов: указание источника само по себе не предоставляет лицензию.

Powered by **SoroushTechCraft** · https://soroushtechcraft.ir/

License: GPL-2.0-or-later.
