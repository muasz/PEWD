# API Documentation - Room Reservation System

## Base URL
```
http://localhost/PEWD/room-reservation/api/
```

## Authentication
Semua endpoint memerlukan session authentication. Login terlebih dahulu melalui `/login.php`.

---

## Endpoints

### 1. Rooms API

#### GET /api/rooms.php
**Description:** Get all rooms atau specific room

**Parameters:**
- `id` (optional) - Get specific room by ID
- `status` (optional) - Filter by status (available/unavailable)

**Examples:**
```bash
# Get all rooms
GET /api/rooms.php

# Get specific room
GET /api/rooms.php?id=1

# Get available rooms only
GET /api/rooms.php?status=available
```

**Response Success (200):**
```json
{
    "success": true,
    "message": "Rooms retrieved",
    "timestamp": "2025-11-25 10:30:00",
    "data": [
        {
            "id": 1,
            "name": "Ruang Rapat A",
            "description": "Ruang rapat dengan kapasitas besar",
            "capacity": 50,
            "image": null,
            "status": "available",
            "created_at": "2025-11-25 08:00:00"
        }
    ]
}
```

---

#### POST /api/rooms.php
**Description:** Create new room (Admin only)

**Authorization:** Admin

**Request Body:**
```json
{
    "name": "Ruang Meeting",
    "description": "Ruang meeting kecil",
    "capacity": 10,
    "status": "available"
}
```

**Response Success (201):**
```json
{
    "success": true,
    "message": "Room created successfully",
    "timestamp": "2025-11-25 10:30:00",
    "data": {
        "id": 5
    }
}
```

**Response Error (400):**
```json
{
    "success": false,
    "message": "Room name is required",
    "timestamp": "2025-11-25 10:30:00"
}
```

---

#### PUT /api/rooms.php
**Description:** Update existing room (Admin only)

**Authorization:** Admin

**Request Body:**
```json
{
    "id": 1,
    "name": "Ruang Rapat A (Updated)",
    "description": "Updated description",
    "capacity": 60,
    "status": "available"
}
```

**Response Success (200):**
```json
{
    "success": true,
    "message": "Room updated successfully",
    "timestamp": "2025-11-25 10:30:00"
}
```

---

#### DELETE /api/rooms.php
**Description:** Delete room (Admin only)

**Authorization:** Admin

**Request Body:**
```json
{
    "id": 5
}
```

**Response Success (200):**
```json
{
    "success": true,
    "message": "Room deleted successfully",
    "timestamp": "2025-11-25 10:30:00"
}
```

---

### 2. Reservations API

#### GET /api/reservations.php
**Description:** Get reservations

**Parameters:**
- `id` (optional) - Get specific reservation by ID
- `status` (optional) - Filter by status (pending/approved/rejected)

**Examples:**
```bash
# Get all reservations (admin: semua, user: milik sendiri)
GET /api/reservations.php

# Get specific reservation
GET /api/reservations.php?id=1

# Get pending reservations only
GET /api/reservations.php?status=pending
```

**Response Success (200) - Admin:**
```json
{
    "success": true,
    "message": "Reservations retrieved",
    "timestamp": "2025-11-25 10:30:00",
    "data": [
        {
            "id": 1,
            "user_id": 2,
            "room_id": 1,
            "date": "2025-11-26",
            "start_time": "09:00:00",
            "end_time": "12:00:00",
            "purpose": "Meeting Tim",
            "status": "pending",
            "created_at": "2025-11-25 08:00:00",
            "user_name": "John Doe",
            "user_email": "john@example.com",
            "room_name": "Ruang Rapat A"
        }
    ]
}
```

---

#### POST /api/reservations.php
**Description:** Create new reservation

**Authorization:** Logged in user

**Request Body:**
```json
{
    "room_id": 1,
    "date": "2025-11-26",
    "start_time": "14:00",
    "end_time": "16:00",
    "purpose": "Presentasi Proyek"
}
```

**Response Success (201):**
```json
{
    "success": true,
    "message": "Reservation created successfully",
    "timestamp": "2025-11-25 10:30:00",
    "data": {
        "id": 10
    }
}
```

**Response Error (409 - Conflict):**
```json
{
    "success": false,
    "message": "Room is already booked at this time",
    "timestamp": "2025-11-25 10:30:00"
}
```

---

#### PUT /api/reservations.php
**Description:** Update reservation status (Admin only)

**Authorization:** Admin

**Request Body:**
```json
{
    "id": 1,
    "status": "approved"
}
```

**Valid status:** `pending`, `approved`, `rejected`

**Response Success (200):**
```json
{
    "success": true,
    "message": "Reservation status updated successfully",
    "timestamp": "2025-11-25 10:30:00"
}
```

---

#### DELETE /api/reservations.php
**Description:** Cancel/delete reservation

**Authorization:** 
- User: Can only delete own pending reservations
- Admin: Can delete any reservation

**Request Body:**
```json
{
    "id": 1
}
```

**Response Success (200):**
```json
{
    "success": true,
    "message": "Reservation deleted successfully",
    "timestamp": "2025-11-25 10:30:00"
}
```

---

## Error Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request (validation error) |
| 401 | Unauthorized (not logged in) |
| 403 | Forbidden (insufficient permissions) |
| 404 | Not Found |
| 405 | Method Not Allowed |
| 409 | Conflict (e.g., time slot already booked) |
| 500 | Internal Server Error |

---

## Example Usage dengan JavaScript

### GET Request
```javascript
fetch('http://localhost/PEWD/room-reservation/api/rooms.php')
    .then(response => response.json())
    .then(data => {
        console.log(data);
    });
```

### POST Request (Create Room)
```javascript
fetch('http://localhost/PEWD/room-reservation/api/rooms.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        name: 'New Room',
        description: 'Description here',
        capacity: 20,
        status: 'available'
    })
})
.then(response => response.json())
.then(data => {
    console.log(data);
});
```

### PUT Request (Update Room)
```javascript
fetch('http://localhost/PEWD/room-reservation/api/rooms.php', {
    method: 'PUT',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        id: 1,
        name: 'Updated Room Name',
        description: 'Updated description',
        capacity: 25,
        status: 'available'
    })
})
.then(response => response.json())
.then(data => {
    console.log(data);
});
```

### DELETE Request
```javascript
fetch('http://localhost/PEWD/room-reservation/api/rooms.php', {
    method: 'DELETE',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        id: 5
    })
})
.then(response => response.json())
.then(data => {
    console.log(data);
});
```

---

## Testing dengan cURL

### GET
```bash
curl http://localhost/PEWD/room-reservation/api/rooms.php
```

### POST
```bash
curl -X POST http://localhost/PEWD/room-reservation/api/rooms.php \
  -H "Content-Type: application/json" \
  -d '{"name":"New Room","description":"Test","capacity":10,"status":"available"}'
```

### PUT
```bash
curl -X PUT http://localhost/PEWD/room-reservation/api/rooms.php \
  -H "Content-Type: application/json" \
  -d '{"id":1,"name":"Updated Room","description":"Test","capacity":15,"status":"available"}'
```

### DELETE
```bash
curl -X DELETE http://localhost/PEWD/room-reservation/api/rooms.php \
  -H "Content-Type: application/json" \
  -d '{"id":5}'
```

---

## Security Features

1. **Authentication Check** - Semua endpoint cek login status
2. **Authorization** - Admin-only endpoints (POST, PUT, DELETE rooms)
3. **Input Validation** - Validasi semua input
4. **Prepared Statements** - Prevent SQL injection
5. **JSON Response** - Consistent response format
6. **HTTP Status Codes** - Proper status codes
7. **Error Handling** - Try-catch blocks

---

## Response Format Standard

**Success:**
```json
{
    "success": true,
    "message": "Operation description",
    "timestamp": "2025-11-25 10:30:00",
    "data": { ... }  // optional
}
```

**Error:**
```json
{
    "success": false,
    "message": "Error description",
    "timestamp": "2025-11-25 10:30:00"
}
```
