# Beauty Salon API

A small Laravel 12 booking API: check open slots, claim one, cancel one. Every endpoint sits behind a shared bearer token.

## Endpoints

- `GET /api/slots` — free times for a date, service and specialist
- `POST /api/book` — claim a slot
- `DELETE /api/appointments/{id}` — cancel a booking and free the slot again

## Run it

```bash
cp .env.example .env
echo "API_TOKEN=your-secret-token" >> .env
docker compose up --build -d
```

The API answers on `http://localhost:8081`:

```bash
curl -H "Authorization: Bearer your-secret-token" \
  "http://localhost:8081/api/slots?date=2030-01-01&service_id=1&specialist_id=1"
```

## Notes

- A booking fits only when the whole service duration lands inside opening hours (09:00–18:00 UTC, 30-minute steps). Override with `SALON_WORK_START`, `SALON_WORK_END` and `SALON_SLOT_STEP`.
- Cancelling flips a flag, so past appointments remain readable.
- There are no user accounts: one `API_TOKEN` covers everything, and an empty token rejects every request with `401`.
- On first start SQLite is created, migrated and seeded with 3 specialists, 3 services and 9 appointments.
