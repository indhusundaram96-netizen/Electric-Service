# HomeCare Services — Service Booking App

## Tech Stack
- **Backend:** PHP 8+ (PDO)
- **Database:** SQLite (`bookings.sqlite`, auto-created on first run)
- **Frontend:** Vanilla HTML5, CSS3, JavaScript (Fetch API)

## Setup Instructions
1. Ensure PHP is installed with `pdo_sqlite` enabled (XAMPP includes this by default).
2. Either place this folder inside `htdocs/` and open `http://localhost/service-booking-app/`, **OR** run:
   ```bash
   php -S localhost:8000