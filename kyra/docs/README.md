# KyraAI

> Platform SaaS Multi-Tenant untuk Bisnis Rental Mobil & Travel di Indonesia dengan WhatsApp AI Sales Assistant.

KyraAI membantu pemilik bisnis rental mobil dan travel dalam mengelola armada, menangani percakapan pelanggan via WhatsApp secara otomatis menggunakan AI, serta mengelola booking dan prospek penjualan — semua dalam satu dashboard terpadu.

## Fitur Utama

| Fitur | Status | Deskripsi |
|-------|--------|-----------|
| Dashboard Admin | ✅ Selesai | Panel admin multi-tenant berbasis Filament PHP 3 |
| Manajemen Armada | ✅ Selesai | CRUD kendaraan, harga, dan fasilitas |
| Inbox Chat | ✅ Selesai | Tampilan WhatsApp Web-style untuk monitor percakapan |
| Booking Pipeline | ✅ Selesai | Tracking booking dari pending hingga selesai |
| Knowledge Base AI | ✅ Selesai | Pengaturan data bisnis untuk AI (jam operasional, FAQ, dll) |
| WhatsApp AI Bot | 🔜 Belum | Bot AI otomatis via Groq (Llama 3) + Fonnte gateway |
| Landing Page | 🔜 Belum | Halaman pemasaran dengan form early access |

## Tech Stack

| Komponen | Teknologi | Versi |
|----------|-----------|-------|
| Backend & Frontend | Laravel | 12.x |
| Admin Panel | Filament PHP | 3.3 |
| Database | PostgreSQL | 18.x (lokal) |
| PHP | PHP | 8.2+ |
| Styling | Tailwind CSS + Alpine.js | - |
| WhatsApp Gateway | Fonnte API | - |
| AI Provider | Groq API (Llama 3.1 70B) | - |
| Cache & Session | File-based (development) | - |

## Arsitektur

```
┌─────────────────────────────────────────────────┐
│                  User / Admin                     │
│         (Browser → Filament Admin Panel)          │
└──────────────────────┬──────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────┐
│              Laravel 12 (Monolith)                │
│  ┌──────────┐ ┌──────────┐ ┌─────────────────┐  │
│  │ Filament │ │ Webhook  │ │ WhatsApp Service │  │
│  │  Admin   │ │Controller│ │   (Fonnte API)   │  │
│  └──────────┘ └──────────┘ └─────────────────┘  │
│  ┌──────────┐ ┌──────────┐ ┌─────────────────┐  │
│  │ AI Service│ │  Queue   │ │   Services      │  │
│  │ (Groq)   │ │  Jobs    │ │ (WA Gateway)    │  │
│  └──────────┘ └──────────┘ └─────────────────┘  │
└──────────────────────┬──────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────┐
│              PostgreSQL (Lokal)                   │
│         Multi-Tenant (tenant_id scoping)          │
└─────────────────────────────────────────────────┘
```

## Setup Environment (Arch Linux)

### 1. Install Dependencies

```bash
# PHP 8.2+ dengan extension yang dibutuhkan
sudo pacman -S php php-pgsql php-intl php-gd php-sodium

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node.js (untuk Vite asset bundling)
sudo pacman -S nodejs npm

# PostgreSQL
sudo pacman -S postgresql
sudo mkdir -p /var/lib/postgres/data
sudo chown postgres:postgres /var/lib/postgres/data
sudo -u postgres initdb -D /var/lib/postgres/data
sudo systemctl enable --now postgresql
```

### 2. Buat Database

```bash
sudo -u postgres psql -c "CREATE USER kyra WITH PASSWORD 'kyra123' CREATEDB;"
sudo -u postgres psql -c "CREATE DATABASE kyra_ai OWNER kyra;"
```

### 3. Clone & Install Project

```bash
git clone <repository-url> kyra
cd kyra

# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Copy file environment
cp .env.example .env
```

### 4. Konfigurasi `.env`

```env
APP_NAME=KyraAI
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kyra_ai
DB_USERNAME=kyra
DB_PASSWORD=kyra123

CACHE_STORE=file
SESSION_DRIVER=file

# WhatsApp Gateway (Fonnte)
FONNTE_TOKEN=token_anda_dari_fonnte
FONNTE_TARGET_NUMBER=628xxxxxxxxxx

# AI (Groq)
GROQ_API_KEY=gsk_xxxxxxxxxxxxx
GROQ_MODEL=llama-3.1-70b-versatile
```

### 5. Jalankan Migration & Seeder

```bash
# Generate application key
php artisan key:generate

# Jalankan semua migration
php artisan migrate:fresh

# Seed data demo (opsional)
php artisan db:seed --class=KyraDemoSeeder
```

### 6. Jalankan Development Server

```bash
# Server Laravel
php artisan serve

# Di terminal terpisah - build asset Vite
npm run dev
```

Buka `http://localhost:8000/admin` di browser.

## Login Dashboard Admin

Setelah menjalankan seeder, gunakan kredensial berikut:

| Field | Value |
|-------|-------|
| URL | `http://localhost:8000/admin` |
| Email | `ashlah@kyraai.id` |
| Password | `password` |

## Struktur Direktori

```
kyra/
├── app/
│   ├── Filament/
│   │   ├── Pages/
│   │   │   ├── InboxPage.php          # Custom inbox chat (WhatsApp Web-style)
│   │   │   └── SettingsPage.php       # Knowledge Base AI & FAQ settings
│   │   ├── Resources/
│   │   │   ├── VehicleResource.php    # CRUD kendaraan
│   │   │   ├── PriceResource.php      # CRUD harga per durasi
│   │   │   ├── FaqResource.php        # CRUD FAQ (hidden, via Settings)
│   │   │   ├── ConversationResource.php # CRUD percakapan (hidden, via Inbox)
│   │   │   ├── BookingIntentResource.php # CRUD booking pipeline
│   │   │   └── LeadResource.php       # CRUD prospek/leads
│   │   └── Widgets/
│   │       ├── StatsOverview.php      # 4 stat cards dashboard
│   │       ├── ConversationsChart.php # Bar chart pesan 7 hari
│   │       └── RecentBookings.php     # Tabel booking pending
│   ├── Models/                        # 9 Eloquent models (UUID-based)
│   ├── Providers/Filament/
│   │   └── AdminPanelProvider.php     # Konfigurasi panel Filament
│   └── Services/
│       └── WhatsAppGatewayService.php # Service kirim WA via Fonnte
├── database/
│   ├── migrations/                    # 14 migration files
│   └── seeders/
│       └── KyraDemoSeeder.php         # Sample data untuk testing
├── resources/views/filament/
│   └── pages/
│       ├── inbox-page.blade.php       # View inbox chat
│       └── settings-page.blade.php    # View settings
└── docs/
    └── konteks.md                     # Konteks & roadmap project
```

## Dokumentasi Lanjutan

- [Database Schema](docs/DATABASE_SCHEMA.md) — Skema database, relasi, dan multi-tenancy
- [Dashboard Guide](docs/DASHBOARD_GUIDE.md) — Panduan penggunaan admin panel
- [Blueprint WhatsApp Bot](docs/BLUEPRINT_WHATSAPP_BOT.md) — Arsitektur bot WA *(to-be)*
- [Blueprint AI Integration](docs/BLUEPRINT_AI_INTEGRATION.md) — Integrasi Groq AI *(to-be)*
- [Blueprint Landing Page](docs/BLUEPRINT_LANDING_PAGE.md) — Halaman pemasaran *(to-be)*

## Lisensi

Proprietary — KyraAI © 2026
