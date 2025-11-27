# Vacancy app 🚀

Aplikasi ini dibangun menggunakan framework **Laravel 9** dan database **MySQL**.

- Menggunakan **Laravel Sanctum** untuk Token-based Authentication.
- Menggunakan **Spatie Permission** untuk manajemen Role (`perusahaan`, `freelancer`).

## Dokumentasi API & Postman

Dokumentasi lengkap mengenai Endpoint, Request Body, dan Contoh Response telah disertakan dalam bentuk **Postman Collection**.

File ini memudahkan Anda untuk melakukan testing API tanpa harus mengetik URL secara manual.
saya menggunakan `library scribe` untuk generate file dokumentasi

### Cara Menggunakan:

1.  **Locate File:**
    Cari file bernama `vacancy.postman_collection.json` di dalam folder root repository ini.

2.  **Import ke Postman:**

    - Buka aplikasi **Postman**.
    - Klik tombol **Import** di pojok kiri atas.
    - Pilih/Drag-and-drop file `vacancy.postman_collection.json`.

3.  **Konfigurasi Environment (Otomatis):**
    Collection ini sudah dikonfigurasi menggunakan variable `{{baseUrl}}` yang mengarah ke `http://127.0.0.1:8000`. Pastikan server Laravel Anda berjalan di port tersebut.

4.  **Langkah Testing (Authentication Flow):**
    Karena API ini menggunakan **Bearer Token**, ikuti urutan berikut:
    - **Langkah 1:** Jalankan request **Login** (atau Register).
    - **Langkah 2:** Salin kode `access_token` dari response JSON yang muncul.
    - **Langkah 3:** Untuk request selanjutnya (misal: _Create Vacancy_), buka tab **Authorization**, pilih tipe **Bearer Token**, dan tempelkan token tersebut.

## Prasyarat Sistem

environment lokal:

- PHP >= 8.0 current use on development using PHP 8.0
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
