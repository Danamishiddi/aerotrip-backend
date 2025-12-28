# AeroTrip Backend API

Flight booking system backend built with PHP & MySQL.

---

## Quick Start

**Base URL:** `http://localhost/aerotrip-backend/api`

---

## Endpoints

### Register
**POST** `/register.php`
```
email=sara@gmail.com&phone=0501234567&password=MyPass123
```

Success:
```json
{
  "status": "success",
  "data": "Registration successful",
  "user_id": 1
}
```

---

### Login
**POST** `/login.php`
```
email=sara@gmail.com&password=MyPass123
```

Success:
```json
{
  "status": "success",
  "data": "Login successful",
  "user": {
    "id": "1",
    "email": "sara@gmail.com",
    "phone": "0501234567"
  }
}
```

---

### Search Flights
**GET** `/search_flights.php`

Examples:
```
/search_flights.php
/search_flights.php?from=RUH&to=DXB
/search_flights.php?class=business
```

Response:
```json
{
  "status": "success",
  "flights": [...]
}
```

---

### Flight Details
**GET** `/flight_details.php?id=1`

---

### Book Flight
**POST** `/booking.php`
```
flight_id=1&user_name=Ahmad Ali&user_email=ahmad@gmail.com&user_phone=0501234567&passengers=2
```

---

### My Bookings
**GET** `/user_bookings.php?email=sara@gmail.com`

---

### Cancel Booking
**POST** `/cancel_booking.php`
```
booking_id=1&user_email=ahmad@gmail.com
```

---

### Reset Password
**POST** `/forgot_password.php`
```
email=sara@gmail.com&phone=0501234567&new_password=NewPass123
```

---

## Response Format

Success:
```json
{"status": "success", "data": "..."}
```

Error:
```json
{"status": "error", "data": "Error message"}
```

---

## Common Errors

- `All fields are required`
- `Email already exists`
- `Invalid email format`
- `Password too short (min 8 chars)`
- `Password must include number and uppercase`
- `Email or password incorrect`
- `Flight not found`
- `Booking not found`

---

## Installation

1. Import `aerotrip_db.sql` into MySQL
2. Update `config/database.php`:
```php
   $host = "localhost";
   $username = "root";
   $password = "";
   $database = "aerotrip_db";
```
3. Start Apache + MySQL
4. Test: `http://localhost/aerotrip-backend/api/search_flights.php`

---

## Security

Basic security practices were applied such as prepared statements and password hashing.

---

## Tech Stack

- PHP 8.2.4
- MySQL
- bcrypt password hashing
- Prepared statements

---

## Team

- UI/UX: Aldana
- Frontend: Mohammed
- Backend: Dana Hassan

---

**Version 1.0.0** - December 2024

## Notes
This project focuses on backend logic and API structure.  
Frontend and advanced authentication are out of scope.