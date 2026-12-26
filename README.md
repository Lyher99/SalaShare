# SalaShare

SalaShare is a study-material library for university students and teachers. The application uses Laravel Blade, Alpine, and Tailwind for the student library and staff workspace. Docker Compose runs the application with MySQL, Redis, Nginx, and background workers.

- [Project plan](SalaShare%20Plan.md)
- [Implementation backlog](docs/superpowers/plans/2026-12-26-salashare.md)
- [LAN deployment and backup runbook](docs/lan-operations.md)
- [Folder map and review workflow](.agents/skills/salashare-project-structure/SKILL.md)

## Run with Docker Compose

Copy `.env.docker.example` to `.env.docker` and set `APP_KEY`, `DB_PASSWORD`, and `MYSQL_ROOT_PASSWORD`. Generate the app key with `openssl rand -base64 32` and prefix the result with `base64:`. Use separate random values for the two database passwords. Keep the app key and database credentials with the local deployment.

```sh
docker compose --env-file .env.docker up --build -d --wait
docker compose --env-file .env.docker exec app php artisan test
```

The default address is `http://127.0.0.1:8000`. If the port is occupied, change `APP_PORT` and `APP_URL` together. Compose runs pending migrations before starting the application and workers. MySQL, Redis, and private uploads use named volumes.

For a new installation, create an administrator with `docker compose --env-file .env.docker exec app php artisan salashare:admin administrator@example.edu`. The command prompts for a password. Sign in at `/staff/login` to create the academic year and assign teachers.

Use `docker compose --env-file .env.docker down` to stop the stack and retain its data.


<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
