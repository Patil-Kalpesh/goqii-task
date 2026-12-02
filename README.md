# GOQii Task Workspace

A task management app with a React frontend, a PHP API, and a MySQL database. Users manage their own tasks. Administrators can view and assign tasks across accounts and browse the user directory.

## Local setup

Use Apache and MySQL through XAMPP, PHP 8.1 or later, Composer, and Node.js 20.19+ on the 20.x line or Node.js 22.12+. Place the project under Apache's document root. The examples use `goqii-task` as the folder name.

### Backend

1. Start Apache and MySQL. Create a database called `task_manager`.
2. From `backend`, run `composer install`.
3. Copy `.env.example` to `.env`. Set your local database credentials, a unique `JWT_SECRET`, and the frontend URL in `CORS_ALLOWED_ORIGIN`. Set `GEMINI_API_KEY` if you want AI-assisted task entry.
4. Run `php migrate.php up`.
5. Run `php database/seeders/seed.php` to create the local demo admin. Sign in with `admin@goqii.test` and `Admin@123`.

### Frontend

1. From `frontend`, run `npm ci`.
2. Set `VITE_API_BASE_URL=http://localhost/goqii-task/backend/public/api` in `frontend/.env`. Use your actual folder name if it differs.
3. Run `npm run dev` and open `http://localhost:5173`.

## Workspace features

- Register a user account and continue to sign-in from the success popup.
- Filter tasks by status and choose 5, 10, 25, or 50 rows per page. The default is five.
- Create and edit tasks in a side panel. On phones, the panel fills the screen and tasks appear as cards.
- Use Gemini to draft task fields from a description, then review them before saving.
- Use the local password reset flow from the sign-in page. The app displays a development reset link because this setup has no email delivery service.

## API and database

Import [the Postman collection](backend/postman_collection.json) to try the authentication, task, user, and AI endpoints. Set the collection's `base_url` to `http://localhost/goqii-task/backend/public` and sign in to obtain a token for protected requests.

[Database design and query notes](backend/database/QUERY_OPTIMIZATION.md) cover the schema, indexes, and query plans.
