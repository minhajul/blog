# Minimal Blog

A lightweight, open-source blog and personal site built with Laravel and Livewire. Write posts, showcase your projects and experience, and keep in touch with readers, all from a single dashboard.

![PHP 8.4+](https://img.shields.io/badge/PHP-8.4+-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire 4](https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-green)](LICENSE)

## Features

- **Blog**: rich text editor with image uploads, and draft, published and archived states
- **Newsletter**: email-verified subscriptions, new post notifications and unsubscribe links
- **Portfolio**: projects, experience and about pages, with sections you can switch on or off
- **Contact form**: messages are emailed to you and listed in the dashboard
- **Single-owner access**: public registration is closed; admins are created from the command line

## Tech Stack

- **Backend**: Laravel 13, MySQL
- **Frontend**: Livewire 4, Flux UI, Tailwind CSS 4, Vite
- **Quality**: Pest, Larastan, Laravel Pint

## Getting Started

You will need PHP 8.4+, Composer, [Bun](https://bun.sh), Node.js and MySQL.

1. Clone the repository and create your environment file:

   ```sh
   git clone https://github.com/minhajul/blog.git
   cd blog
   cp .env.example .env
   ```

2. Create a MySQL database and set the `DB_*` values in `.env`.

3. Install dependencies, run the migrations and build the assets:

   ```sh
   composer run setup
   php artisan storage:link
   ```

4. Create your admin account:

   ```sh
   php artisan admin:create-user
   ```

5. Start the development environment:

   ```sh
   composer run dev
   ```

The site is now available at `http://127.0.0.1:8000`, and you can sign in at `/login`.

To explore with sample content, run `php artisan db:seed`. It also creates a demo admin account (`admin@example.com` / `password`), so use it for local development only.

## Configuration

These optional `.env` values personalise the site. Links left empty are hidden.

| Variable | Purpose |
|----------|---------|
| `CONTACT_EMAIL` | Receives contact form messages; defaults to the owner's account email |
| `CV_URL` | "Download CV" button on the About page |
| `LINKEDIN_URL`, `GITHUB_URL`, `TWITTER_URL` | Profile links in the footer |

Emails are queued, so production needs a running queue worker and a configured mailer.

## Development

| Command | Description |
|---------|-------------|
| `composer run test` | Run the test suite |
| `composer run analyse` | Run static analysis |
| `composer run lint` | Fix code style |

## Contributing

Contributions are welcome. Please open an issue to discuss larger changes, and run the test suite and code style fixer before submitting a pull request.

## License

Released under the [MIT License](LICENSE).

## Author

Built by [Minhajul](https://github.com/minhajul).
