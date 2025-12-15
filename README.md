# Payment Processing System

Payment processing system for SunFinance interview.

## 🚀 Quick Start

### With Docker
```bash
docker-compose up -d
docker-compose exec app ./bin/migrate.php --force --seed
# API available at http://localhost:8080
# PostgreSQL: localhost:5433
```

### Without Docker
```bash
composer install

# Setup PostgreSQL database
sudo -u postgres psql
CREATE DATABASE sunfinance;
CREATE USER sunfinance WITH ENCRYPTED PASSWORD 'sunfinance123';
GRANT ALL PRIVILEGES ON DATABASE sunfinance TO sunfinance;
\q

# Run migrations
./bin/migrate.php --force --seed
# or: composer migrate -- --force --seed

# Start server
composer startphp
# or: php -S localhost:8000 -t public
```

## 📋 Features

- **Payment processing** - validation, duplicate detection, exit codes
- **Payment assignment** - exact/over/under payment with refunds
- **Console** - CSV import, date reports, migrations
- **REST API** - POST /api/payment (HTTP 201/400/409)
- **Error handling** - exit codes (0/1/2/3), proper logging
- **Logging** - Monolog to storage/logs/app.log
- **Communication** - NotificationService abstraction
- **Docker** - PHP-FPM, Nginx, PostgreSQL
- **Testing** - PHPUnit (13 unit tests with transactions)
- **Security** - SQL injection/XSS protection, input sanitization

## 🎯 Architecture

```
src/
├── Http/          # API (Controller, Router)
├── Models/        # Entities
├── Repository/    # Data access
├── Services/      # Business logic (PaymentProcessor, NotificationService)
├── Utils/         # CSV reader
└── Validators/    # Input validation

bin/               # CLI commands (import.php, report.php, migrate.php)
config/            # Database configuration
docker/            # Docker configs
public/            # Web root (index.php)
storage/           # Logs (app.log)
tests/             # PHPUnit tests (Unit, Feature)

```

## 💻 Usage

### Composer Scripts
```bash
composer test                            # PHPUnit
composer startphp                        # PHP server (localhost:8000)
composer migrate -- --force --seed       # Migrations
composer import -- --file=path.csv       # Import CSV
composer report -- --date=YYYY-MM-DD     # Generate report
```

### Console
```bash
./bin/import.php --file=exampleData/import/payments.csv
./bin/report.php --date=2022-12-12
./bin/migrate.php --force --seed
```
Exit codes: `0` = success, `1` = duplicate, `2` = amount error, `3` = date error

### REST API
```bash
php -S localhost:8000 -t public

curl -X POST http://localhost:8000/api/payment \
  -H "Content-Type: application/json" \
  -d '{"firstname":"John","lastname":"Doe","paymentDate":"2022-12-16 10:00:00","amount":100.00,"description":"LN12345678","paymentReference":"ref123"}'
```
Response: `201` = created, `400` = validation, `409` = duplicate

## 🐳 Docker

```bash
docker-compose up -d
docker-compose exec app ./bin/migrate.php --force --seed
docker-compose exec app ./bin/import.php --file=exampleData/import/payments.csv
docker-compose exec app ./vendor/bin/phpunit
docker-compose down
```

Services: PHP 8.3-FPM, Nginx (:8080), PostgreSQL 14 (:5433)

## 🧪 Testing

```bash
composer test
```

Test structure: `tests/Unit/` (13 tests with DB transactions), `tests/Feature/` (4 API tests, need server)

## 🔧 Technologies

PHP 8.3, PostgreSQL 14, Composer (Monolog, PHPUnit), Docker, PSR-4
