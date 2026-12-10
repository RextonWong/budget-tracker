# Budget Tracker

## Product goals

- Build an iPhone-friendly expense tracker for Malaysian payments. The goal is to capture digital expenses without typing amounts or sharing individual receipts.
- The planned interface is a Safari Home Screen web app inspired by the functionality of Money+ Cute Expense Tracker. Use an original interface and avoid requiring App Store distribution.
- Use iOS Shortcuts for supported device events and Laravel for intake and the ledger. Keep SQLite for local testing. PostgreSQL is the planned deployment database.

## Workspace and Git

- Keep the checkout in the user's project directory. Ask for a destination before creating a checkout elsewhere. Avoid Codex application, task, and output directories.
- This project belongs to the user's personal GitHub account at `RextonWong/budget-tracker`. Keep personal GitHub authentication scoped to this repository. Preserve the user's global Git configuration and company credentials.
- Commit work on local `main`. Push the commit to a GitHub review branch and open or update a PR targeting `main`. Use the existing branch for updates to an open PR. Leave the merge to the user unless explicitly requested.
- At handoff, [PR #1](https://github.com/RextonWong/budget-tracker/pull/1) carries the Laravel app on `laravel-shortcut-intake`. Check its current status before choosing a base. If it is still open, use its branch to get the Laravel code. See [README.md](README.md) for setup.
- When giving the user shell commands, provide copy-pasteable commands one per line. Explicitly call out any values they need to replace.

## Backend today

- Laravel 13 runs `POST /api/shortcuts/transactions`. The endpoint uses a bearer token configured through `SHORTCUTS_INGEST_TOKEN`. It is a single-user pilot.
- TNG intake accepts the Notification trigger's title and body. The parser supports the verified successful outgoing transfer format. Unknown formats return `422`. The Apple Pay intake accepts a merchant and a MYR amount in integer sen.
- The client supplies a UUID per event. An identical retry returns `200` with the original row, a new submission returns `201`, and a valid different payload that reuses the UUID returns `409`. This handles retries of one submission. Reconciling the same purchase across Wallet, alerts, and statements is future work.
- Unknown transfers need review and stay outside spending totals. The recipient classifier supports exact-name category rules supplied by the caller. Saving and applying user rules through the product is still pending. People can share a display name, and a single recipient can receive payments for different purposes.
- Run `php artisan test` for the application suite or `php artisan test --filter=ShortcutTransactionTest` for intake. The local HTTP smoke test saved the synthetic RM0.01 transfer as 1 sen and returned the same row on retry.

## iPhone test results and next steps

1. **Confirmed on the user's iPhone.** An iOS 27 Notification automation captured the Title and Body of an outgoing TNG eWallet transfer in Notes. An in-store Apple Pay tap triggered the Wallet Shortcut and wrote to Notes. A Shopee in-app Apple Pay checkout did not trigger the Wallet tap Shortcut.
2. **Next real TNG sample.** Inspect the alert after a normal merchant QR checkout for amount, merchant, and wording. Add parser coverage only once the format is observed. A QR payment to a personal account can still look like a transfer. Offer one-tap classification and an optional remembered category for repeat stall owners.
3. **Next online-payment sample.** Check whether Wallet or the card issuer sends a separate alert with amount and merchant. Try a Notification-based Shortcut if it does. Use card statements for coverage gaps. Keep the in-store and notification tests independent while measuring duplicate events.
4. **Next delivery test.** Set up private HTTPS on the next laptop and send the README's fake TNG payload using a separate manual Shortcut. Check for one database row across two requests with the same event ID. The previous laptop served Laravel locally, but Tailscale HTTPS was never activated. Use a fresh token and a test database. Keep the existing Notes automations available for observing live formats.

## Private data

- The GitHub repository is public. Use synthetic recipients and merchants in examples, fixtures, logs shared externally, and PRs. Keep `.env`, tokens, SQLite files, real notifications, and account details out of Git.
