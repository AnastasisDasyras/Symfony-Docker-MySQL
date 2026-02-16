# Symfony 8 + Docker + MySQL + Vue.js Boilerplate

A modern, production-ready boilerplate for building web applications with Symfony 8, Vue.js 3, MySQL 8, and Docker.

## Tech Stack

- **PHP 8.4** with Symfony 8.0
- **Vue.js 3.5** via Symfony AssetMapper (no build step required)
- **MySQL 8.0** with Doctrine ORM
- **Docker** with PHP-FPM, NGINX, MySQL, and PHPMyAdmin
- **Hotwired Turbo & Stimulus** for enhanced page interactions

## Requirements

- [Docker](https://www.docker.com/) & Docker Compose

## Quick Start

1. **Clone the repository**

   ```bash
   git clone <repository-url>
   cd Symfony-Docker-MySQL
   ```

2. **Configure environment variables** (optional)

   Edit the root `.env` file to change default ports or database credentials:

   ```dotenv
   NGINX_PORT=8080
   MYSQL_PORT=3306
   PHPMYADMIN_PORT=8081
   MYSQL_DATABASE=symfony
   MYSQL_USER=symfony
   MYSQL_PASSWORD=symfony
   MYSQL_ROOT_PASSWORD=root
   ```

3. **Build and start the containers**

   ```bash
   docker compose up -d --build
   ```

4. **Install PHP dependencies**

   ```bash
   docker compose exec php composer install
   ```

5. **Access the application**

   | Service    | URL                        |
   |------------|----------------------------|
   | App        | http://localhost:8080       |
   | PHPMyAdmin | http://localhost:8081       |

## Project Structure

```
├── docker/
│   ├── nginx/default.conf      # NGINX configuration
│   └── php/Dockerfile          # PHP 8.4-FPM with extensions
├── app/                        # Symfony application
│   ├── assets/                 # Vue.js & Stimulus frontend
│   │   ├── app.js              # Vue.js entry point
│   │   ├── controllers/        # Stimulus controllers
│   │   └── styles/             # CSS
│   ├── config/                 # Symfony configuration
│   ├── migrations/             # Doctrine migrations
│   ├── public/                 # Web root
│   ├── src/
│   │   ├── Controller/         # HTTP controllers
│   │   ├── Entity/             # Doctrine entities
│   │   └── Repository/         # Doctrine repositories
│   ├── templates/              # Twig templates
│   ├── composer.json
│   └── importmap.php           # Frontend dependency map
├── docker-compose.yml
└── .env                        # Docker environment variables
```

## Docker Services

| Service      | Image               | Internal Port | External Port |
|--------------|----------------------|---------------|---------------|
| **php**      | PHP 8.4-FPM (custom)| 9000          | —             |
| **nginx**    | nginx:stable-alpine  | 80            | 8080          |
| **mysql**    | mysql:8.0            | 3306          | 3306          |
| **phpmyadmin** | phpmyadmin:latest  | 80            | 8081          |

## Common Commands

All commands are run from the project root.

```bash
# Start containers
docker compose up -d

# Stop containers
docker compose down

# Enter the PHP container
docker compose exec php bash

# Run Symfony console commands
docker compose exec php php bin/console <command>

# Create a new controller
docker compose exec php php bin/console make:controller

# Create a new entity
docker compose exec php php bin/console make:entity

# Generate a migration
docker compose exec php php bin/console make:migration

# Run migrations
docker compose exec php php bin/console doctrine:migrations:migrate

# Clear cache
docker compose exec php php bin/console cache:clear

# Add a JavaScript package (via AssetMapper)
docker compose exec php php bin/console importmap:require <package>

# Run tests
docker compose exec php php bin/phpunit
```

## Frontend (Vue.js)

Vue.js 3 is integrated through Symfony's **AssetMapper** — no Webpack or Vite needed. Dependencies are managed via `importmap.php`.

The Vue app mounts on the `#vue-app` element defined in `app/templates/base.html.twig`. Edit `app/assets/app.js` to start building your Vue components.

To add a new JavaScript package:

```bash
docker compose exec php php bin/console importmap:require <package-name>
```

## Database

The MySQL database is pre-configured and accessible from the Symfony app using:

```
DATABASE_URL="mysql://symfony:symfony@mysql:3306/symfony?serverVersion=8.0&charset=utf8mb4"
```

Use Doctrine to manage your schema:

```bash
# Create an entity
docker compose exec php php bin/console make:entity

# Generate & run migrations
docker compose exec php php bin/console make:migration
docker compose exec php php bin/console doctrine:migrations:migrate
```

PHPMyAdmin is available at [http://localhost:8081](http://localhost:8081) (server: `mysql`, user: `symfony`, password: `symfony`).

## License

MIT
