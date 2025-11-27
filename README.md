# Vacancy app 🚀

Aplikasi ini dibangun menggunakan framework **Laravel 9** dan database **MySQL**.

- Menggunakan **Laravel Sanctum** untuk Token-based Authentication.
- Menggunakan **Spatie Permission** untuk manajemen Role (`perusahaan`, `freelancer`).

## Prasyarat Sistem

environment lokal:

- PHP >= 8.0
- Composer
- MySQL Database

---

## Instalasi

### 1. Clone Repository

### 2. Install Library

```bash
composer install
```

### 3. Set Env

```bash
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vacancyApp
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate App Key

```bash
php artisan key:generate
```

### 5. Database & Seeding

Untuk akses user dummy bisa lihat di file UserSeeder.php
atau buat sendiri menggunakan fitur register

```bash
php artisan migrate
php artisan db:seed
```

### 6. Setup Storage

```bash
php artisan storage:link
```

### 7. Jalankan Aplikasi

```bash
php artisan serve
```
