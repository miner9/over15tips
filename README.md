# Over15 Tips
Προγνωστικά Over 1.5 γκολ με βάση τα στατιστικά της σεζόν (Poisson, βλ. `analyse()` στο `lib.php`).
- `php build.php` → στατικό site στο `dist/`
- `analysis.php` → ανάλυση αγώνα σε ελληνικά (`/agonas/`) και αγγλικά (`/en/match/`, πρότυπο `en.php`)
- `php telegram.php tips|results` → Telegram
- GitHub Action: `.github/workflows/update.yml` (κάθε 3 ώρες) → branch `site` → Cloudflare Pages
Secrets: `FOOTBALL_API_KEY`, `TG_BOT_TOKEN` · Variables: `TG_CHAT_ID`, `TELEGRAM_URL`, `SITE_URL`, `SITE_EMAIL` (προαιρετικό)
