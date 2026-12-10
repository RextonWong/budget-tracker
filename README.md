# Budget Tracker

Laravel backend for capturing Malaysian payment events from iPhone Shortcuts.

## Pick up on a new laptop

The Laravel app and intake endpoint are in [PR #1](https://github.com/RextonWong/budget-tracker/pull/1). While the PR is open, clone its branch:

```powershell
git clone --branch laravel-shortcut-intake https://github.com/RextonWong/budget-tracker.git
Set-Location budget-tracker
```

After the PR is merged, clone the default branch. The `.env`, SQLite files, and installed dependencies are local to each machine. The steps below recreate the environment. Use a new intake token and update the iPhone Shortcut's Authorization header when you connect it to the new laptop.

## Local setup

PHP 8.4 with SQLite and Composer are enough to run the intake API locally.
Run these lines from the project directory on a fresh checkout.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite
php artisan migrate
php artisan test
```

For HTTP testing, generate a token locally:

```powershell
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Paste the output after `SHORTCUTS_INGEST_TOKEN=` in `.env`. An existing checkout can keep its `.env` and SQLite database. Never share the token in the public repository.

### Verify intake before connecting an iPhone

```powershell
php artisan test --filter=ShortcutTransactionTest
```

The suite uses an in-memory SQLite database. It checks the known RM0.01 TNG transfer, identical retries and event ID conflicts, token enforcement, unsupported notifications, and a sample MYR Apple Pay purchase.

### Resume the phone tests

- The iPhone has captured a TNG transfer notification and an in-store Apple Pay tap in Notes. Keep those Shortcuts for collecting real samples.
- The next TNG merchant QR purchase should establish whether its push alert contains the amount and merchant. A Shopee checkout did not fire the Wallet tap trigger. Check whether Wallet or the card issuer sends a separate notification for online purchases.
- To test iPhone-to-Laravel delivery, start Laravel on the new laptop and establish a private HTTPS route the phone can reach. Run a separate manual Shortcut with the sample TNG payload below. The HTTPS route is still pending, and testing requires no payment.

## Shortcut requests

Send `POST /api/shortcuts/transactions` using a JSON body. In Shortcuts, use **Get Contents of URL**, set **Method** to **POST**, set **Request Body** to **JSON**, and add an `Authorization` header with `Bearer YOUR_TOKEN`. Replace `YOUR_TOKEN` with the secret from `.env`. For real iPhone events, use an HTTPS URL that your iPhone can reach.

Generate one UUID for each captured event and reuse it with the same payload on retries. Replace the sample UUIDs below with your event UUIDs. An optional `occurred_at` timestamp uses a numeric UTC offset, as in `2026-12-07T18:30:00+08:00`. If omitted, the saved row still has a server receipt time in `created_at`.

### Observed TNG transfer format

Pass the Notification trigger’s Title and Body fields through the `title` and `body` keys. The endpoint recognizes the successful outgoing transfer format below and stores the transfer for review. TNG merchant QR formats require a sample alert before support can be added.

```json
{
  "event_id": "9bdcb0bc-667b-4151-b47f-a2aec81ba354",
  "source": "tng",
  "title": "Transfer Successful.",
  "body": "RM 0.01 has been successfully transferred to SAMPLE RECIPIENT."
}
```

### Apple Pay sample

Supply an integer amount in sen and a merchant name. For example, RM6.50 is `650`. An in-store tap reached Notes. Verify the format of the amount provided by Wallet before converting it to sen in the live Shortcut.

```json
{
  "event_id": "a9a73193-e3f4-4905-8481-53d37747a35e",
  "source": "apple_pay",
  "amount_sen": 650,
  "currency": "MYR",
  "merchant": "Sample Coffee"
}
```

The API returns `201` for a new record, `200` for an identical retry, `409` for a reused event ID with a different supported payload, and `422` for invalid or unsupported input. The database stores the extracted transaction fields. The intake token is for a single-user pilot.
