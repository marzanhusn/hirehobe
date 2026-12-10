# AI Log

| Feature | Prompt (summary) | What AI gave | What I changed / why |
|---|---|---|---|
| Code review & race-condition check (Dec 2026) | "How can I prevent two users from booking the same time slot at the exact same second in PDO/MySQL?" | Explained `SELECT ... FOR UPDATE` row locking inside a transaction so concurrent requests wait in queue | Kept my original 3-way slot check (service, helper, seeker) and wrapped it in a transaction with deterministic row locks |
| Google Sign-In token check (Dec 2026) | "How do I verify a Google Identity Services `id_token` on the server side in plain PHP without Composer?" | Showed how to validate `aud`, `email_verified`, and `email` via Google's `tokeninfo` endpoint and CSRF check | Built `google_auth.php`, wired the GIS popup button into `login.php` and `register.php`, set up OAuth credentials/test users in Google Cloud Console, and tested both flows locally |
| Upload security & documentation (Dec 2026) | "What `.htaccess` rule stops uploaded files from executing as PHP in Apache, and does my `README.md` folder tree look clear?" | Suggested `php_flag engine off` / `RemoveHandler` in `uploads/.htaccess` and pointed out a nested path typo in my folder tree | Added `uploads/.htaccess`, fixed the file path in the repo root, and wrote the `README.md` setup instructions |

