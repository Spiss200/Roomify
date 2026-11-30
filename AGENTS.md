<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
<<<<<<< HEAD
## Frontend quality gate — Modern Web Guidance
Before creating/modifying any HTML/Blade/CSS/JS/TS in this repo, load the
modern-web-guidance skill and query its CLI for the relevant guide; apply
baseline-compatible, accessible, performant patterns (keyboard focus & inert,
prefers-reduced-motion, labelled forms, semantic landmarks, no layout shift).
After changes, run the MWG legacy scan on touched files and fix issues before committing.
=======


## Frontend quality gate — Modern Web Guidance

Before creating/modifying any HTML/Blade/CSS/JS/TS in this repo, apply these rules

(reference: modern-web-guidance skill/CLI; bila folder skill tidak ada di mesin ini,

jalankan `DISABLE_TELEMETRY=1 npx modern-web-guidance@latest install` atau ikuti aturan ini langsung):

Landmark HTML semantik (header/nav/main/footer), satu h1 per halaman, form control ber-label.
Fokus keyboard terlihat (:focus-visible); inert/aria-hidden pada latar saat modal terbuka.
Hormati prefers-reduced-motion pada semua animasi/transisi.
Tanpa layout shift: width/height atau aspect-ratio pada gambar/media; lazy-load di bawah lipatan.
Kontras >= 4.5:1 untuk teks; makna tidak boleh bergantung pada warna saja.
Pakai pola CSS/JS baseline modern; hindari API deprecated.
Setelah perubahan, jalankan legacy-scan MWG pada file tersentuh (sesuai docs-nya) dan perbaiki temuan sebelum commit.
>>>>>>> 1c7e930c0a16c989b1a0ef262be6a27508bfb980
