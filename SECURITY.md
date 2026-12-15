# Security policy

This early release is not production-ready. Never submit real student information or install on a production WordPress site before review.

Implemented: capability checks for metadata writes, nonce verification, sanitization, escaped output, bounded question count and duration, server-side answer comparison, short-lived result token, and no outbound network calls.

Remaining: server-enforced duration and attempt lifecycle, durable audit/result storage, rate limiting, automated tests, WordPress Plugin Check, staging install/uninstall and ZIP inspection.

No code can guarantee identical classification by every host scanner. Investigate alerts using the exact flagged file and scanner report.
