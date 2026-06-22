# Database Schema — KyraAI

> Dokumentasi lengkap skema database PostgreSQL untuk platform KyraAI.
> Semua tabel menggunakan **UUID** sebagai primary key dan menerapkan konsep **Multi-Tenancy** melalui kolom `tenant_id`.

## Daftar Isi

1. [Diagram Relasi](#diagram-relasi)
2. [Detail Tabel](#detail-tabel)
3. [Multi-Tenancy](#multi-tenancy)
4. [Index & Performa](#index--performa)
5. [Eloquent Models](#eloquent-models)

---

## Diagram Relasi

```
┌─────────────┐
│   tenants   │ ◄──────────────────────────────────────┐
│─────────────│                                        │
│ id (uuid)   │                                        │
│ name        │                                        │
│ wa_number   │                                        │
│ ...         │                                        │
└──────┬──────┘                                        │
       │ 1:N                                           │
       ├──────────────► users                          │
       ├──────────────► vehicles ──(1:N)──► prices     │
       ├──────────────► faqs                           │
       ├──────────────► conversations                  │
       │                  │ 1:N                        │
       │                  ├──► messages                │
       │                  └──► booking_intents ────────┤
       ├──────────────► booking_intents ◄──────────────┘
       └──────────────► leads (nullable tenant_id)
```

---

## Detail Tabel

### 1. `tenants`

Tabel utama untuk data bisnis/tenant. Setiap tenant adalah satu bisnis rental mobil atau travel.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `name` | varchar | NO | - | Nama bisnis (juga sebagai slug URL) |
| `business_type` | varchar | NO | `rental_car` | `rental_car` atau `travel` |
| `whatsapp_number` | varchar | NO | - | Nomor WA bisnis (unique, untuk routing webhook) |
| `operational_hours` | json | YES | - | Jam operasional terstruktur |
| `operational_hours_text` | text | YES | - | Jam operasional (teks untuk AI knowledge base) |
| `address` | text | YES | - | Alamat bisnis |
| `pickup_info` | text | YES | - | Info lokasi & titik jemput (untuk AI) |
| `payment_methods` | text | YES | - | Metode pembayaran (untuk AI) |
| `logo_url` | varchar | YES | - | URL logo bisnis |
| `subscription_plan` | varchar | NO | `starter` | `starter` / `pro` / `business` |
| `is_active` | boolean | NO | `true` | Status aktif tenant |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

**Digunakan oleh AI sebagai Knowledge Base:** Kolom `operational_hours_text`, `pickup_info`, dan `payment_methods` di-inject ke dalam System Prompt AI secara dinamis per tenant.

---

### 2. `users`

User yang bisa login ke dashboard admin. Setiap user terikat ke satu tenant.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `tenant_id` | uuid | NO | - | FK → `tenants.id` (cascade delete) |
| `name` | varchar | NO | - | Nama lengkap |
| `email` | varchar | NO | unique | Email untuk login |
| `password` | varchar | NO | - | Hashed password |
| `role` | varchar | NO | `staff` | `owner` atau `staff` |
| `remember_token` | varchar | YES | - | - |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

---

### 3. `vehicles`

Data armada kendaraan milik tenant.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `tenant_id` | uuid | NO | - | FK → `tenants.id` (cascade delete) |
| `name` | varchar | NO | - | Nama kendaraan (contoh: "Toyota Avanza Veloz 2023") |
| `category` | varchar | NO | `car` | `mpv`, `suv`, `hatchback`, `sedan`, `hiace`, `motorcycle` |
| `brand` | varchar | NO | - | Merek (Toyota, Honda, dll) |
| `year` | integer | NO | - | Tahun produksi |
| `plate_number` | varchar | NO | - | Nomor polisi |
| `stock_total` | integer | NO | `1` | Jumlah unit |
| `photo_url` | varchar | YES | - | URL foto kendaraan |
| `facilities` | json | YES | - | Array fasilitas: `["AC", "Audio", "7 Seater", ...]` |
| `is_available` | boolean | NO | `true` | Status ketersediaan (AI tidak menawarkan yang `false`) |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

**Penting:** Kendaraan dengan `is_available = false` TIDAK akan ditawarkan oleh AI ke pelanggan via WhatsApp.

---

### 4. `prices`

Daftar harga sewa per kendaraan per durasi. Satu kendaraan bisa memiliki banyak harga.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `tenant_id` | uuid | YES | - | FK → `tenants.id` (null on delete) |
| `vehicle_id` | uuid | NO | - | FK → `vehicles.id` (cascade delete) |
| `duration_type` | varchar | NO | - | `12h`, `24h`, `weekly`, `monthly` |
| `price` | numeric | NO | - | Harga dalam Rupiah |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

**Contoh data:**
| Kendaraan | Durasi | Harga |
|-----------|--------|-------|
| Toyota Avanza | 12h | 150,000 |
| Toyota Avanza | 24h | 250,000 |
| Toyota Avanza | weekly | 1,500,000 |
| Toyota Avanza | monthly | 5,000,000 |

---

### 5. `faqs`

Daftar FAQ (Frequently Asked Questions) milik tenant. Data ini di-inject ke System Prompt AI.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `tenant_id` | uuid | NO | - | FK → `tenants.id` (cascade delete) |
| `question` | text | NO | - | Pertanyaan |
| `answer` | text | NO | - | Jawaban |
| `is_active` | boolean | NO | `true` | Hanya FAQ aktif yang di-inject ke AI |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

---

### 6. `conversations`

Percakapan antara pelanggan dan sistem (AI/Admin). Setiap nomor telepon pelanggan = satu conversation.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `tenant_id` | uuid | NO | - | FK → `tenants.id` (cascade delete) |
| `customer_phone` | varchar | NO | - | Nomor WA pelanggan |
| `customer_name` | varchar | YES | - | Nama pelanggan (jika diketahui) |
| `status` | varchar | NO | `active` | `active`, `closed`, `handover` |
| `last_message_at` | timestamp | YES | - | Timestamp pesan terakhir (untuk sorting) |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

**Status percakapan:**
- `active` — AI aktif membalas otomatis
- `handover` — Admin ambil alih, AI dinonaktifkan sementara
- `closed` — Percakapan selesai/ditutup

**Index:** `(tenant_id, customer_phone)` untuk pencarian cepat pelanggan berdasarkan nomor.

---

### 7. `messages`

Pesan individual dalam sebuah percakapan.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `conversation_id` | uuid | NO | - | FK → `conversations.id` (cascade delete) |
| `sender` | varchar | NO | - | `customer`, `ai`, atau `admin` |
| `content` | text | NO | - | Isi pesan |
| `message_type` | varchar | NO | `text` | `text`, `image`, `document` |
| `is_read` | boolean | NO | `false` | Sudah dibaca admin (untuk badge unread) |
| `created_at` | timestamp | YES | - | - |

**Catatan:** Tabel ini tidak menggunakan `updated_at` karena pesan tidak di-update setelah dibuat. Timestamp `created_at` di-set otomatis via model event `creating`.

---

### 8. `booking_intents`

Niat booking yang terdeteksi dari percakapan. Bisa dibuat otomatis oleh AI atau manual oleh admin.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `conversation_id` | uuid | NO | - | FK → `conversations.id` (cascade delete) |
| `tenant_id` | uuid | NO | - | FK → `tenants.id` (cascade delete) |
| `customer_name` | varchar | NO | - | Nama pelanggan |
| `customer_phone` | varchar | NO | - | Nomor WA pelanggan |
| `vehicle_name` | varchar | NO | - | Nama kendaraan yang diminati |
| `start_date` | date | NO | - | Tanggal mulai sewa |
| `end_date` | date | NO | - | Tanggal selesai sewa |
| `pickup_location` | varchar | YES | - | Lokasi jemput (opsional) |
| `status` | varchar | NO | `pending` | `pending`, `confirmed`, `completed`, `cancelled` |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

**Alur status:**
```
pending → confirmed → completed
   ↓         ↓
cancelled  cancelled
```

---

### 9. `leads`

Prospek/leads dari landing page atau sumber lain.

| Kolom | Tipe | Nullable | Default | Keterangan |
|-------|------|----------|---------|------------|
| `id` | uuid | NO | auto | Primary key |
| `tenant_id` | uuid | YES | - | FK → `tenants.id` (null on delete, nullable) |
| `phone` | varchar | NO | - | Nomor telepon |
| `name` | varchar | NO | - | Nama |
| `source` | varchar | NO | `landing_page` | `landing_page`, `whatsapp`, `referral`, `other` |
| `status` | varchar | NO | `new` | `new`, `contacted`, `converted` |
| `created_at` | timestamp | YES | - | - |
| `updated_at` | timestamp | YES | - | - |

**Catatan:** `tenant_id` bersifat nullable karena lead dari landing page belum tentu terikat ke tenant tertentu.

---

## Multi-Tenancy

### Konsep

KyraAI menggunakan model **Single Database, Shared Schema** dengan kolom `tenant_id` di setiap tabel sebagai pemisah data antar tenant.

### Implementasi di Database

Setiap tabel (kecuali `tenants` itu sendiri) memiliki kolom `tenant_id` yang merupakan foreign key ke `tenants.id`:

```sql
-- Contoh: tabel vehicles
CREATE TABLE vehicles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    -- ... kolom lainnya
);
```

**Aturan cascade:**
- `tenant_id` → `ON DELETE CASCADE` (hapus tenant = hapus semua datanya)
- `leads.tenant_id` → `ON DELETE SET NULL` (lead tetap ada walau tenant dihapus)

### Implementasi di Filament PHP

Filament menangani scoping data secara otomatis melalui konfigurasi di `AdminPanelProvider`:

```php
// app/Providers/Filament/AdminPanelProvider.php
->tenant(Tenant::class, slugAttribute: 'name')
```

**User Model** mengimplementasikan interface `HasTenants`:

```php
// app/Models/User.php
class User extends Authenticatable implements FilamentUser, HasTenants
{
    public function getTenants(Panel $panel): Collection
    {
        return collect([$this->tenant]); // User punya 1 tenant
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant->getKey() === $this->tenant_id; // Hanya tenant sendiri
    }
}
```

**Tenant Model** mengimplementasikan interface `HasName` dan `HasAvatar`:

```php
// app/Models/Tenant.php
class Tenant extends Model implements HasAvatar, HasName
{
    public function getFilamentName(): string
    {
        return $this->name; // Ditampilkan di tenant switcher
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->logo_url; // Avatar dari logo bisnis
    }
}
```

**Hasil:** Saat user login, Filament otomatis menambahkan `WHERE tenant_id = ?` di setiap query. User dari Rental A tidak bisa melihat data Rental B.

---

## Index & Performa

Index custom yang ditambahkan untuk optimasi query:

| Tabel | Index | Kolom | Tujuan |
|-------|-------|-------|--------|
| `messages` | `idx_messages_sender_read` | `(sender, is_read)` | Badge unread count |
| `messages` | `idx_messages_created_at` | `created_at` | Chart & filter tanggal |
| `conversations` | `idx_conversations_status` | `status` | Filter status |
| `conversations` | `idx_conversations_last_msg` | `last_message_at` | Sorting inbox |
| `booking_intents` | `idx_booking_intents_status` | `status` | Tab filter booking |
| `booking_intents` | `idx_booking_intents_created` | `created_at` | Sorting booking |
| `leads` | `idx_leads_status` | `status` | Filter lead |
| `leads` | `idx_leads_source` | `source` | Filter sumber lead |

---

## Eloquent Models

### Daftar Models

| Model | File | Primary Key |
|-------|------|-------------|
| `Tenant` | `app/Models/Tenant.php` | UUID |
| `User` | `app/Models/User.php` | UUID |
| `Vehicle` | `app/Models/Vehicle.php` | UUID |
| `Price` | `app/Models/Price.php` | UUID |
| `Faq` | `app/Models/Faq.php` | UUID |
| `Conversation` | `app/Models/Conversation.php` | UUID |
| `Message` | `app/Models/Message.php` | UUID |
| `BookingIntent` | `app/Models/BookingIntent.php` | UUID |
| `Lead` | `app/Models/Lead.php` | UUID |

Semua model menggunakan trait `HasUuids` dari Laravel.

### Relasi Antar Model

```php
// Tenant
Tenant -> hasMany -> User
Tenant -> hasMany -> Vehicle
Tenant -> hasMany -> Faq
Tenant -> hasMany -> Conversation
Tenant -> hasMany -> BookingIntent
Tenant -> hasMany -> Lead

// User
User -> belongsTo -> Tenant

// Vehicle
Vehicle -> belongsTo -> Tenant
Vehicle -> hasMany -> Price

// Price
Price -> belongsTo -> Tenant
Price -> belongsTo -> Vehicle

// Faq
Faq -> belongsTo -> Tenant

// Conversation
Conversation -> belongsTo -> Tenant
Conversation -> hasMany -> Message
Conversation -> hasMany -> BookingIntent
Conversation -> hasOne -> Message (latestMessage)

// Message
Message -> belongsTo -> Conversation

// BookingIntent
BookingIntent -> belongsTo -> Conversation
BookingIntent -> belongsTo -> Tenant

// Lead
Lead -> belongsTo -> Tenant (nullable)
```

### Contoh Penggunaan

```php
// Ambil semua kendaraan milik tenant yang sedang login
$vehicles = auth()->user()->tenant->vehicles;

// Ambil percakapan aktif dengan pesan terbaru
$conversations = Conversation::where('status', 'active')
    ->with(['messages' => fn($q) => $q->latest()->limit(1)])
    ->latest('last_message_at')
    ->get();

// Buat booking intent dari percakapan
BookingIntent::create([
    'conversation_id' => $conversation->id,
    'tenant_id' => $conversation->tenant_id,
    'customer_name' => $conversation->customer_name,
    'customer_phone' => $conversation->customer_phone,
    'vehicle_name' => 'Toyota Avanza 2023',
    'start_date' => '2026-06-25',
    'end_date' => '2026-06-27',
    'status' => 'pending',
]);
```
