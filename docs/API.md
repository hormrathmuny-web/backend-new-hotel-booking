# Backend API Reference

This document describes the JSON API currently registered in `routes/api.php`. All paths below are relative to `/api` (for example, `GET /api/site`). The API uses JSON request and response bodies unless an endpoint accepts image uploads. Dates use `YYYY-MM-DD`; times use 24-hour `HH:mm`. Successful responses generally wrap payloads in `{"data": ...}`.

## Authentication and common behavior

- Public endpoints need no token. Protected customer endpoints use `Authorization: Bearer <token>` from customer login or registration. Admin endpoints use the separate admin token from `POST /api/admin/auth/login`.
- Tokens expire after 30 days. Logout deletes the current token.
- Send `Accept: application/json`; send `Content-Type: application/json` for JSON bodies.
- Validation errors return HTTP 422 with `message` and field-keyed `errors`. Missing resources return 404; protected endpoints reject missing/invalid credentials with 401. Booking, inquiry, event, restaurant and skybar submissions are limited to 10 requests/minute.
- Reservation cancellation is reference-based and does not require authentication. Keep the returned reference.

## Public content

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/site` | Site settings, home experiences and gallery. |
| GET | `/api/room-types` | Room types. Optional `checkIn` and `checkOut` query dates calculate availability; supply both. |
| GET | `/api/room-types/{roomType}` | One room type by ID. |
| GET | `/api/attractions` | Active attractions, activity names and `hotelMapQuery`. |
| GET | `/api/halls` | Active venue, equipment, catering, package and event options. |
| GET | `/api/restaurant` | Restaurant times, occasions, seating, packages and party limit. |
| GET | `/api/skybar` | Skybar areas, occasions, seating and opening hours. |

Room type objects include `id`, `type`, `name`, `price`, `inventory`, `available`, `maxAdults`, `maxChildren`, `size`, `description`, `image`, `photos`, and `amenities`. Image values are URLs or null. Catalog endpoints return only active selectable options.

## Guest submissions and cancellations

All guest submissions accept `name` (2–100 chars; `guestName` is also accepted as an alias), `email` (valid email, max 150), and `phone` (8–15 digits, optionally formatted with `+`, spaces, hyphens or parentheses). The server trims and normalizes these fields. Optional text fields are nullable. Successful create calls return HTTP 201 and a generated `reference`.

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/bookings` | Create a room booking. |
| POST | `/api/concierge-inquiries` | Request an attraction/activity. |
| PATCH | `/api/concierge-inquiries/{reference}/cancel` | Cancel an inquiry. |
| POST | `/api/hall-requests` | Submit an event quote or booking request. |
| PATCH | `/api/hall-requests/{reference}/cancel` | Cancel an event request. |
| POST | `/api/restaurant-reservations` | Request a restaurant reservation. |
| PATCH | `/api/restaurant-reservations/{reference}/cancel` | Cancel a restaurant reservation. |
| POST | `/api/skybar-reservations` | Request a skybar reservation. |
| PATCH | `/api/skybar-reservations/{reference}/cancel` | Cancel a skybar reservation. |

### `POST /api/bookings`

Required JSON: `name`, `email`, `phone`, `roomId` (existing room type ID), `checkIn` (today or later), `checkOut` (after checkIn), `adults` (1–20), and `children` (0–20). Occupancy must fit the room type and inventory must be available for the entire date range. An optional valid customer Bearer token associates the booking with that account. Response data includes `reference`, `status`, `roomId`, `roomName`, guest/contact fields, dates, guest counts, `nights`, and `total`.

### `POST /api/concierge-inquiries`

Additional required fields: `attractionId` (existing attraction ID), `activity` (max 255), and `guests` (1–30). Optional: `date` (today or later) and `notes` (max 2000). Response data includes the reference, `status`, attraction/activity, date, guest and contact details, notes, and `createdAt`.

### `POST /api/hall-requests`

Additional required fields: `requestType` (`quote` or `booking`), `venueId`, `eventType` (active catalog value), `eventDate` (today or later), `startTime`, `duration` (2, 3, 4, 5, 6, 8, 10 or 12 hours), `guests`, `seating` (active catalog value), `cateringId`, and `packageId`. `equipment` is an optional array of equipment IDs; `notes` is optional (max 2000). Guest count must fit the venue. The response includes the request, estimate breakdown, total and deposit.

### `POST /api/restaurant-reservations`

Additional required fields: `date` (today or later), `time` (active catalog time), `guests` (at most the catalog `partyLimit`), `occasion`, `seating` (catalog value), and `packageRequest` (catalog value). Optional: `dietaryNotes`, `specialRequests` (each max 2000). For same-day bookings, the time must not have passed. Response includes `reference`, `status`, date/time, guest count, selected options and labels.

### `POST /api/skybar-reservations`

Additional required fields: `areaId`, `date` (today or later), `time` (`HH:mm` within opening hours), `guests` (within area capacity), `seating` (active catalog name), and `occasion` (active catalog name). Optional: `requests` (max 2000). Response includes reference, status, area, seating, date/time, guests, occasion, spend and deposit.

Cancellation endpoints return the updated resource under `data`; cancellation is idempotent and sets status to `cancelled`.

## Customer account

| Method | Path | Auth | Request / result |
|---|---|---|---|
| POST | `/api/auth/register` | Public | `{name,email,password,password_confirmation}`; returns user and token (201). |
| POST | `/api/auth/login` | Public | `{email,password}`; returns user and token. |
| GET | `/api/auth/me` | Customer | Returns current user. |
| POST | `/api/auth/logout` | Customer | Revokes current token. |
| GET | `/api/account/bookings` | Customer | Returns bookings associated with the user or their email. |
| PUT | `/api/account/profile` | Customer | Requires `name`, `email`; optional `current_password`, `password`, `password_confirmation`. Password change requires the correct current password. |

Customer user fields are `id`, `name`, `email`, `isAdmin`, and `isActive`. Passwords must be at least 8 characters and confirmed. Profile update returns `id`, `name`, `email`, and `isAdmin`.

## Admin API

All routes below require the admin Bearer token, except login. Customer tokens do not authorize admin requests.

| Method | Path | Purpose / body |
|---|---|---|
| POST | `/api/admin/auth/login` | `{email,password}`; returns admin user and token. |
| GET | `/api/admin/auth/me` | Current administrator. |
| POST | `/api/admin/auth/logout` | Revoke current admin token. |
| GET | `/api/admin/activity-logs` | Optional filters: `search`, `type`, `date` (`YYYY-MM-DD`); paginated 50/page. |
| GET | `/api/admin/customers` | Optional `search`; paginated 50/page. |
| PATCH | `/api/admin/customers/{customer}` | Any of `name`, `email`, `isActive`. |
| GET | `/api/admin/room-types` | List room types. |
| POST | `/api/admin/room-types` | Create room type; multipart form for images. |
| POST | `/api/admin/room-types/{roomType}` | Update room type; multipart form (POST with files). |
| DELETE | `/api/admin/room-types/{roomType}` | Delete room type. |
| GET | `/api/admin/attractions` | List attractions. |
| POST | `/api/admin/attractions` | Create attraction; multipart image upload. |
| POST | `/api/admin/attractions/{attraction}` | Update attraction; multipart image upload. |
| DELETE | `/api/admin/attractions/{attraction}` | Delete attraction. |
| GET | `/api/admin/bookings` | List bookings. |
| PATCH | `/api/admin/bookings/{booking}` | `{status}`: `pending`, `confirmed`, `cancelled`, or `completed`. |
| GET | `/api/admin/hall-requests` | List event requests. |
| PATCH | `/api/admin/hall-requests/{hallRequest}` | `{status}`: `requested`, `confirmed`, `cancelled`, or `completed`. |
| GET | `/api/admin/restaurant-reservations` | List restaurant reservations. |
| PATCH | `/api/admin/restaurant-reservations/{restaurantReservation}` | Same request statuses. |
| GET | `/api/admin/skybar-reservations` | List skybar reservations. |
| PATCH | `/api/admin/skybar-reservations/{skybarReservation}` | Same request statuses. |
| GET | `/api/admin/concierge-inquiries` | List concierge inquiries. |
| PATCH | `/api/admin/concierge-inquiries/{conciergeInquiry}` | Same request statuses. |
| POST | `/api/admin/site-settings` | Update site contact fields and images; multipart form. |

Room type create/update fields: `name`, `price`, `star`, `max_adults`, `max_children`, `inventory`, optional `size`, `description`, `floor`, `accessories`, `thumbnail`, `photos[]`; updates may include `remove_photos[]`. Attraction fields: `name`, `category`, `description`, `hours`, `distance`, `travel_time`, `map_query`, optional `tip`, `sort_order`, `is_active`, and image. Site settings require `hotel_name`, `address`, `phone`, `email`; optional `hero_image`, `story_image`, `gathering_image` and corresponding `remove_*_image` booleans. See the active catalogs before selecting IDs or option values.

Admin list endpoints return `data` arrays except activity logs and customers, which use Laravel pagination metadata. Status updates return `{data:{id,status}}`. Site update returns camelCase settings fields and image URLs.

## Example

```http
POST /api/bookings
Accept: application/json
Content-Type: application/json
Authorization: Bearer <optional-customer-token>
```

```json
{
  "name": "Alex Example",
  "email": "alex@example.com",
  "phone": "+1 555 123 4567",
  "roomId": 1,
  "checkIn": "2027-01-12",
  "checkOut": "2027-01-15",
  "adults": 2,
  "children": 0
}
```

```json
{
  "data": {
    "reference": "SE-XXXXXXXXXX",
    "status": "confirmed",
    "roomId": 1,
    "roomName": "Example room",
    "guestName": "Alex Example",
    "email": "alex@example.com",
    "phone": "+1 555 123 4567",
    "checkIn": "2027-01-12",
    "checkOut": "2027-01-15",
    "adults": 2,
    "children": 0,
    "nights": 3,
    "total": 450
  }
}
```

IDs, available option values, prices and server availability are environment data; fetch the relevant public catalog before submitting a request.

## Swagger / OpenAPI

The machine-readable Swagger-compatible OpenAPI 3.0 specification is [openapi.yaml](openapi.yaml). Load that file in Swagger Editor or Swagger UI to browse and try the API. The spec documents the current routes; its server URL can be changed to match your local or deployed backend.
