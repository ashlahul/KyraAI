# KyraAI - Project Context

## Overview
**KyraAI** adalah platform SaaS multi-tenant untuk bisnis rental mobil dan travel di Indonesia.

### Fitur Utama
1. **WhatsApp AI Sales Assistant** - Bot AI yang menangani percakapan calon pelanggan via WhatsApp, menjawab pertanyaan tentang kendaraan, harga, FAQ, dan mendeteksi niat booking.
2. **Dashboard Admin** - Panel admin berbasis Filament PHP untuk mengelola kendaraan, harga, FAQ, percakapan, booking intent, dan leads.
3. **Landing Page** - Halaman pemasaran dengan form early access untuk lead generation.

---

## Tech Stack

| Komponen         | Teknologi                          |
|------------------|-------------------------------------|
| Backend/Frontend | Laravel 12 (Monolith)              |
| Admin Panel      | Filament PHP 3.x (Multi-tenant)    |
| Database         | PostgreSQL (Supabase)              |
| Styling          | Tailwind CSS + Alpine.js           |
| WhatsApp Gateway | Fonnte (Webhook & API)             |
| AI Provider      | Groq API (Model Llama 3.1 70B)     |

---

## Aturan Pengembangan

1. Gunakan sintaks **PHP 8.2+**, `declare(strict_types=1)`, dan best practices Laravel 11/12.
2. Gunakan **UUID** untuk primary key di semua tabel custom.
3. Kode harus bersih, modular, dan berikan komentar seperlunya (jangan berlebihan).
4. **JANGAN tulis semua file sekaligus.** Tunggu instruksi untuk lanjut ke fase berikutnya.
5. Setiap fase dikerjakan bertahap dan divalidasi sebelum lanjut.

---

## Skema Database (Multi-Tenant)

### 1. `tenants`
| Kolom              | Tipe     | Keterangan                        |
|--------------------|----------|-----------------------------------|
| id                 | uuid (PK)|                                   |
| name               | string   | Nama bisnis                       |
| business_type      | string   | rental_car / travel               |
| whatsapp_number    | string   | Nomor WA bisnis (untuk routing)   |
| operational_hours  | json     | Jam operasional                   |
| address            | text     | Alamat bisnis                     |
| logo_url           | string   | URL logo                          |
| subscription_plan  | string   | starter / pro / business          |
| is_active          | boolean  |                                   |

### 2. `users`
| Kolom      | Tipe       | Keterangan                     |
|------------|------------|--------------------------------|
| id         | uuid (PK)  |                                |
| tenant_id  | uuid (FK)  | ke tenants.id                  |
| name       | string     |                                |
| email      | string     | unique                         |
| password   | string     |                                |
| role       | enum       | owner / staff                  |

### 3. `vehicles`
| Kolom          | Tipe       | Keterangan                     |
|----------------|------------|--------------------------------|
| id             | uuid (PK)  |                                |
| tenant_id      | uuid (FK)  | ke tenants.id                  |
| name           | string     | Nama kendaraan                 |
| category       | string     | car / bus / motorcycle         |
| brand          | string     |                                |
| year           | integer    |                                |
| plate_number   | string     |                                |
| stock_total    | integer    |                                |
| photo_url      | string     |                                |
| facilities     | json       | AC, manual/auto, dll           |
| is_available   | boolean    |                                |

### 4. `prices`
| Kolom          | Tipe       | Keterangan                       |
|----------------|------------|----------------------------------|
| id             | uuid (PK)  |                                  |
| vehicle_id     | uuid (FK)  | ke vehicles.id                   |
| duration_type  | string     | 12h / 24h / weekly / monthly     |
| price          | decimal    |                                  |

### 5. `faqs`
| Kolom      | Tipe       | Keterangan                     |
|------------|------------|--------------------------------|
| id         | uuid (PK)  |                                |
| tenant_id  | uuid (FK)  | ke tenants.id                  |
| question   | text       |                                |
| answer     | text       |                                |
| is_active  | boolean    |                                |

### 6. `conversations`
| Kolom            | Tipe       | Keterangan                     |
|------------------|------------|--------------------------------|
| id               | uuid (PK)  |                                |
| tenant_id        | uuid (FK)  | ke tenants.id                  |
| customer_phone   | string     |                                |
| customer_name    | string     | nullable                       |
| status           | string     | active / closed / handover     |
| last_message_at  | timestamp  |                                |

### 7. `messages`
| Kolom            | Tipe       | Keterangan                        |
|------------------|------------|-----------------------------------|
| id               | uuid (PK)  |                                   |
| conversation_id  | uuid (FK)  | ke conversations.id               |
| sender           | string     | customer / ai / admin             |
| content          | text       |                                   |
| message_type     | string     | text / image / document           |
| created_at       | timestamp  |                                   |

### 8. `booking_intents`
| Kolom            | Tipe       | Keterangan                           |
|------------------|------------|--------------------------------------|
| id               | uuid (PK)  |                                      |
| conversation_id  | uuid (FK)  | ke conversations.id                  |
| tenant_id        | uuid (FK)  | ke tenants.id                        |
| customer_name    | string     |                                      |
| customer_phone   | string     |                                      |
| vehicle_name     | string     |                                      |
| start_date       | date       |                                      |
| end_date         | date       |                                      |
| pickup_location  | string     | nullable                             |
| status           | string     | pending / confirmed / cancelled      |

### 9. `leads`
| Kolom   | Tipe       | Keterangan                     |
|---------|------------|--------------------------------|
| id      | uuid (PK)  |                                |
| tenant_id| uuid (FK) | ke tenants.id (nullable)       |
| phone   | string     |                                |
| name    | string     |                                |
| source  | string     | landing_page / whatsapp        |
| status  | string     | new / contacted / converted    |

---

## Roadmap Pengembangan

### Fase 1: Database Migrations & Models
- Buat migration untuk semua 9 tabel di atas.
- Buat Eloquent Models dengan relasi yang benar (`belongsTo`, `hasMany`).
- Gunakan `$guarded = []` atau `$fillable` yang sesuai.
- Pastikan foreign key menggunakan `cascadeOnDelete()`.

### Fase 2: Filament Admin Panel (Multi-Tenant)
- Setup Filament Panel dengan fitur Multi-tenancy aktif (menggunakan `tenant_id`).
- Buat Filament Resources untuk: Vehicle, Price, Faq, Conversation, Message, BookingIntent, Lead.
- Untuk Vehicle Resource: form dengan TextInput, Select (category), Toggle (is_available), FileUpload (photo). Tabel dengan search, filter by category, dan actions.
- Buat Dashboard Widget: Total Conversations Hari Ini, Total Booking Intents, Chart pesan 7 hari terakhir.
- Semua resource hanya menampilkan data milik tenant user yang sedang login.

### Fase 3: Logika Inti WhatsApp Bot & AI
- `WhatsAppController` dengan method `handleWebhook(Request $request)`:
  - Menerima data POST dari Fonnte (payload: `phone`, `message`, `timestamp`).
  - Mencari tenant berdasarkan `whatsapp_number`.
  - Menyimpan pesan masuk ke `messages` dan update/create `conversation`.
  - Dispatch `ProcessAIReplyJob` ke queue.
- `AIService`:
  - Method `generateReply(Tenant $tenant, Conversation $conversation, string $userMessage)`.
  - Ambil data vehicles, prices, dan FAQs milik tenant.
  - Bangun System Prompt dinamis yang menyuntikkan (inject) data tersebut.
  - Panggil Groq API dengan model `llama-3.1-70b-versatile`.
  - Kembalikan teks balasan dari AI.
- `WhatsAppGatewayService`:
  - Method `sendMessage(string $phone, string $message)`.
  - Panggil API Fonnte (`https://api.fonnte.com/send`) menggunakan token dari `.env`.
- `ProcessAIReplyJob`:
  - Panggil `AIService` untuk dapat balasan.
  - Panggil `WhatsAppGatewayService` untuk kirim balasan.
  - Simpan balasan AI ke `messages`.
  - Jika AI mendeteksi niat booking, buat record baru di `booking_intents`.

### Fase 4: Landing Page
- Buat Landing Page sederhana dan modern menggunakan Blade + Tailwind CSS.
- Sections: Hero (dengan CTA ke WA), Features, Pricing (Starter, Pro, Business), dan Form Early Access.
- Form submit ke `LeadController` untuk menyimpan data ke tabel `leads`.

---

## Konfigurasi Environment (`.env`)

```env
# AI GROQ
GROQ_API_KEY=gsk_xxx
GROQ_MODEL=llama-3.1-70b-versatile

# WHATSAPP GATEWAY (Fonnte)
FONNTE_TOKEN=rJW2eWCSOskVGovTL25H
FONNTE_TARGET_NUMBER=625922428154

# DATABASE
DB_CONNECTION=pgsql
DB_HOST=aws-1-ap-southeast-2.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.thmyqjcaazttwmweltdm
```

---

## Status Progress
- [x] Setup Laravel project
- [x] Koneksi ke Supabase PostgreSQL
- [x] Setup Fonnte webhook + ngrok
- [ ] **Fase 1: Database Migrations & Models** (selanjutnya)
- [ ] Fase 2: Filament Admin Panel
- [ ] Fase 3: WhatsApp Bot & AI
- [ ] Fase 4: Landing Page
