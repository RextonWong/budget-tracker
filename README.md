# Budget Tracker

Laravel backend for capturing Malaysian payment events from iPhone Shortcuts.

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

In `.env`, set `SHORTCUTS_INGEST_TOKEN` to a random secret of at least 32 characters.
An existing checkout with `.env` and `database/database.sqlite` already set up can keep those files.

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

Supply an integer amount in sen and a merchant name. For example, RM6.50 is `650`. The shape of the Wallet fields from a real iPhone tap still needs verification.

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
