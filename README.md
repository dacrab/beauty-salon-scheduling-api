# Beauty Salon Scheduling API

A small Laravel 12 take-home exercise: a booking API to list open slots, book one, and cancel a booking. Every endpoint requires a shared bearer token.

## Endpoints

All endpoints expect `Authorization: Bearer <API_TOKEN>` and return JSON.

### `GET /api/slots`

Query: `date` (`YYYY-MM-DD`), `service_id`, `specialist_id`.

```bash
curl -H "Authorization: Bearer your-secret-token" \
  "http://localhost:8081/api/slots?date=2030-01-01&service_id=1&specialist_id=1"
```

Returns `{"data": [{"specialist_id": 1, "start_time": "...", "end_time": "..."}]}`.

### `POST /api/book`

Body: `date`, `service_id`, `specialist_id`, `start_time` (`HH:MM`).

```bash
curl -X POST "http://localhost:8081/api/book" \
  -H "Authorization: Bearer your-secret-token" \
  -H "Content-Type: application/json" \
  -d '{"date":"2030-01-01","service_id":1,"specialist_id":1,"start_time":"09:00"}'
```

Returns `201` with the appointment. A taken slot returns `409`; a time outside opening hours returns `422`.

### `DELETE /api/appointments/{id}`

Marks the appointment as canceled and frees the slot again.

```bash
curl -X DELETE "http://localhost:8081/api/appointments/1" \
  -H "Authorization: Bearer your-secret-token"
```

## Run it

```bash
cp .env.example .env
echo "API_TOKEN=your-secret-token" >> .env
docker compose up --build -d
```

The API listens on `http://localhost:8081`. On first start SQLite is created, migrated, and seeded with 3 specialists, 3 services, and 9 appointments.

## Tests

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

## Notes

- Opening hours default to 09:00–18:00 UTC in 30-minute steps. Override with `SALON_WORK_START`, `SALON_WORK_END`, and `SALON_SLOT_STEP`.
- A booking fits only when the whole service duration lands inside opening hours.
- Cancelling flips a flag, so past appointments remain readable.
- There are no user accounts; one `API_TOKEN` covers everything, and an empty token rejects every request with `401`.
