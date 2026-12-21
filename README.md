# Laravel Membership & Billing API (demo)

A small personal demo I built to show how I structure a membership
billing API in Laravel. It is not a production product and it does
not process real payments.

The domain is familiar to me from membership work: plans, a member
subscribing to a plan, an invoice for the first payment, and a
payment webhook that marks the invoice paid or the membership
past due.

## Stack

- PHP 8.4, Laravel 12
- Sanctum token auth
- SQLite by default (MySQL/Postgres work via `.env`)
- Database queue for the welcome-email job
- PHPUnit feature tests

## Run it

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Or with Docker:

```bash
docker compose up --build
```

Seeded demo user: `demo@example.com` / `password`
Seeded plans: Basic Monthly, Pro Monthly, Pro Yearly.

## API

| Method | Endpoint | Auth | Notes |
| --- | --- | --- | --- |
| POST | `/api/register` | no | Returns a Sanctum token |
| POST | `/api/login` | no | Returns a Sanctum token |
| GET | `/api/me` | token | Current user |
| POST | `/api/logout` | token | Revokes current token |
| GET | `/api/plans` | no | Active plans |
| GET | `/api/memberships` | token | Your memberships |
| POST | `/api/memberships` | token | Body: `{"plan_id": 1}`. Creates membership + first invoice |
| GET | `/api/memberships/{id}` | token | Owner only |
| POST | `/api/memberships/{id}/cancel` | token | Stops renewal, access until end date |
| GET | `/api/invoices` | token | Your invoices |
| POST | `/api/invoices/{id}/pay` | token | Demo stub, marks invoice paid |
| POST | `/api/webhooks/payments` | HMAC | See below |

Example:

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@example.com","password":"password"}' | jq -r .token)

curl -s localhost:8000/api/plans
curl -s -X POST localhost:8000/api/memberships \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"plan_id":2}'
```

## Webhook

`POST /api/webhooks/payments` expects an `X-Webhook-Signature`
header: the hex HMAC-SHA256 of the raw request body, using
`DEMO_WEBHOOK_SECRET` from `.env`.

```json
{"event_id":"evt_123","type":"payment.succeeded","invoice_number":"INV-XXXXXXXXXX"}
```

- `payment.succeeded` marks the invoice paid.
- `payment.failed` marks the membership `past_due`.
- Providers retry webhooks, so `event_id` is unique in the
  database and a repeat delivery is a no-op.

## Design choices worth noting

- Money is stored as integer cents (`price_cents`, `amount_cents`),
  never floats.
- Subscribing creates the membership and first invoice in one
  database transaction (`app/Services/MembershipService.php`).
- The welcome email is a queued job (`SendMembershipWelcome`).
  In this demo it only logs; a real app would send a mailable.
- Controllers check ownership explicitly before returning a
  membership or invoice.

## Tests

```bash
php artisan test
```

Feature tests cover auth, subscribing, ownership checks,
cancellation, the demo pay stub, and webhook signature,
idempotency and failure handling.

## What is deliberately not here

- Real payment gateway integration (the pay endpoint and webhook
  provider are stubs)
- Renewals / recurring billing runs
- Proration, refunds, tax, dunning emails
- Admin UI or frontend

Those are the obvious next steps if this were going further.
