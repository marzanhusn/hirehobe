# AI Log

| Feature | Prompt (summary) | What AI gave | What I changed / why |
|---|---|---|---|
| Code review and repair (Dec 2026) | "Is there a problem with the code? Fix it, explain, give full code and a commit plan." | Found missing helper functions and constants, schema mismatch, missing service_form.php; rewrote security.php, config.php, schema.sql, Booking::create (row locks), status transitions, urgent-offer rules | Reviewed every change; imported schema and ran the test checklist myself |
| Documents | "Make the proposal and technical document like my university format and fix the info." | Rebuilt the PDF to match the real code (urgent hire, 7 tables, real endpoints) | Checked names, counts and setup steps against the repository |

Built without AI: the first version of the double-booking check (service, helper and seeker slot checks). The row-locking improvement was suggested by Claude (see above) and I can explain it: locking both users' rows in id order makes competing bookings run one after another.
