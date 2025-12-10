# Veterinary Management System - API Documentation

## Base URL
\`\`\`
http://localhost:8000/api
\`\`\`

## Authentication
All API endpoints (except `/auth/login`) require a valid session cookie set during login.

### Login
**POST** `/auth/login`
\`\`\`json
{
  "username": "owner1",
  "password": "owner123"
}
\`\`\`

Response:
\`\`\`json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user_id": 1,
    "role": "pet_owner"
  }
}
\`\`\`

### Get Current User
**GET** `/auth/user`

Response:
\`\`\`json
{
  "success": true,
  "message": "User data retrieved",
  "data": {
    "user_id": 1,
    "username": "owner1",
    "email": "john.smith@email.com",
    "role": "pet_owner",
    "first_name": "John",
    "last_name": "Smith"
  }
}
\`\`\`

### Logout
**POST** `/auth/logout`

## Animals

### Get All Animals
**GET** `/animals?page=1&per_page=10`

**Permissions:**
- Admin/Vet: All animals
- Pet Owner: Only their animals

Response:
\`\`\`json
{
  "success": true,
  "message": "Animals retrieved",
  "data": [...],
  "pagination": {
    "total": 4,
    "page": 1,
    "per_page": 10,
    "total_pages": 1
  }
}
\`\`\`

### Get Single Animal
**GET** `/animals?id=1`

### Create Animal
**POST** `/animals`

**Permissions:** Admin, Veterinarian

\`\`\`json
{
  "owner_id": 1,
  "name": "Max",
  "species": "Dog",
  "breed": "Golden Retriever",
  "date_of_birth": "2020-03-15",
  "weight_kg": 28.5
}
\`\`\`

### Update Animal
**PUT** `/animals?id=1`

\`\`\`json
{
  "name": "Max Updated",
  "species": "Dog",
  "breed": "Golden Retriever",
  "weight_kg": 29.2
}
\`\`\`

## Appointments

### Get Appointments
**GET** `/appointments?page=1&per_page=10`

**Permissions:**
- Admin/Vet: All appointments
- Pet Owner: Only their appointments

### Create Appointment
**POST** `/appointments`

**Permissions:** Admin, Veterinarian

\`\`\`json
{
  "animal_id": 1,
  "vet_id": 1,
  "appointment_date": "2025-01-15 10:00:00",
  "reason_for_visit": "Regular Checkup",
  "notes": "Annual wellness check"
}
\`\`\`

### Update Appointment Status
**PUT** `/appointments?id=1`

\`\`\`json
{
  "status": "completed"
}
\`\`\`

Valid statuses: `scheduled`, `completed`, `cancelled`

## Prescriptions

### Get Prescriptions
**GET** `/prescriptions?page=1&per_page=10`

**Permissions:**
- Admin/Vet: All prescriptions
- Pet Owner: Only their prescriptions

### Create Prescription
**POST** `/prescriptions`

**Permissions:** Admin, Veterinarian

\`\`\`json
{
  "animal_id": 1,
  "vet_id": 1,
  "treatment_id": 1,
  "medication_name": "Amoxicillin",
  "dosage": "250mg",
  "frequency": "Every 8 hours",
  "duration_days": 10,
  "refills_remaining": 2
}
\`\`\`

## Error Responses

All error responses follow this format:
\`\`\`json
{
  "success": false,
  "message": "Error description",
  "errors": null
}
\`\`\`

### HTTP Status Codes
- `200` - OK
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `405` - Method Not Allowed
- `500` - Server Error

## Usage Examples

### Example: Get Pet Owner's Animals using cURL
\`\`\`bash
curl -X GET "http://localhost:8000/api/animals?page=1&per_page=5" \
  -b "PHPSESSID=your_session_cookie" \
  -H "Content-Type: application/json"
\`\`\`

### Example: Create Appointment using JavaScript
\`\`\`javascript
fetch('http://localhost:8000/api/appointments', {
  method: 'POST',
  credentials: 'include',
  headers: {
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    animal_id: 1,
    vet_id: 1,
    appointment_date: '2025-01-15 10:00:00',
    reason_for_visit: 'Regular Checkup'
  })
})
.then(response => response.json())
.then(data => console.log(data));
\`\`\`

## Rate Limiting & Security

- All API endpoints validate session security
- Pet owners cannot access other owners' data (enforced at database level)
- All changes are logged in audit_log table
- Veterinarians have read-only access to owner profiles
- IP address tracking for all requests
