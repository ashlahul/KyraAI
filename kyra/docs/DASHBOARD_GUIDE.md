# Panduan Dashboard Admin — KyraAI

> Dokumentasi lengkap penggunaan Dashboard Admin berbasis Filament PHP 3 untuk platform KyraAI.
> Dashboard ini dirancang untuk pemilik bisnis rental mobil dan travel di Indonesia.

## Daftar Isi

1. [Akses Dashboard](#akses-dashboard)
2. [Navigasi Sidebar](#navigasi-sidebar)
3. [Dashboard (Overview)](#dashboard-overview)
4. [Inbox Chat](#inbox-chat)
5. [Manajemen Armada](#manajemen-armada)
6. [Paket & Harga](#paket--harga)
7. [Booking Pipeline](#booking-pipeline)
8. [Prospek / Leads](#prospek--leads)
9. [Pengaturan](#pengaturan)
10. [Multi-Tenancy](#multi-tenancy)

---

## Akses Dashboard

| Item | Detail |
|------|--------|
| URL | `http://localhost:8000/admin` |
| Email | `ashlah@kyraai.id` (atau email user yang terdaftar) |
| Password | `password` |

Setelah login, pengguna akan diarahkan ke tenant switcher (jika punya lebih dari satu tenant), lalu masuk ke halaman Dashboard.

---

## Navigasi Sidebar

```
┌─────────────────────────────┐
│  📊 Dashboard               │  ← Overview stats & charts
│                             │
│  📋 INBOX                   │
│  💬 Inbox Chat     [3]      │  ← Badge: jumlah pesan belum dibaca
│                             │
│  🚚 MANAJEMEN ARMADA        │
│  🚛 Kendaraan               │  ← CRUD kendaraan
│  💲 Harga                   │  ← CRUD harga per durasi
│                             │
│  📅 BOOKING                 │
│  📅 Booking        [1]      │  ← Badge: jumlah booking pending
│                             │
│  👤 PROSPEK                 │
│  👥 Leads                   │  ← CRUD prospek/leads
│                             │
│  ⚙️ PENGATURAN              │
│  ⚙️ Pengaturan              │  ← Knowledge Base AI & FAQ
└─────────────────────────────┘
```

**Konfigurasi UI:**
- Primary color: **WhatsApp Green (#25D366)**
- Font: Inter
- Sidebar: Collapsible on desktop
- SPA mode: Enabled (navigasi tanpa reload halaman)

---

## Dashboard (Overview)

Halaman pertama yang tampil setelah login. Berisi ringkasan performa bisnis.

### Stat Cards (4 Widget)

| Widget | Ikon | Warna | Data Source |
|--------|------|-------|-------------|
| **Pesan Masuk Hari Ini** | Trending Up/Down | Hijau/Merah | `messages` dimana `created_at = today`. Termasuk sparkline chart 7 hari dan trend % vs kemarin. |
| **Booking Berhasil** | Calendar Days | Hijau | `booking_intents` dimana `status = confirmed` |
| **Prospek Pending Follow-up** | Clock | Kuning | Jumlah `pending bookings` + `new leads` + `handover conversations` |
| **Total Armada Aktif** | Truck | Biru | `vehicles` dimana `is_available = true` |

**Performa:** Semua stat di-cache selama 30 detik untuk menghindari query berulang ke database.

### Chart Widget

**Grafik Batang (Bar Chart) — Pesan Masuk 7 Hari Terakhir**

- Tipe: Bar chart dengan warna hijau WhatsApp
- Data: Jumlah pesan per hari dalam 7 hari terakhir
- Label: Format Indonesia (Sen, 22 Jun)
- Cache: 5 menit

### Tabel Widget

**Booking Intent Terbaru**

Menampilkan 5 booking dengan status `pending` yang membutuhkan konfirmasi admin.

| Kolom | Keterangan |
|-------|-----------|
| Pelanggan | Nama pelanggan |
| Telepon | Nomor WA |
| Kendaraan | Nama mobil/motor |
| Mulai | Tanggal mulai sewa |
| Selesai | Tanggal selesai sewa |
| Lokasi | Lokasi jemput |
| Diterima | Waktu booking dibuat (relative) |
| Status | Badge "Perlu Konfirmasi" |

**Aksi langsung dari dashboard:**
- **Konfirmasi** — Ubah status ke `confirmed`
- **Detail** — Buka halaman detail booking

---

## Inbox Chat

> Halaman paling krusial — tampilan mirip WhatsApp Web untuk memonitor dan membalas percakapan pelanggan.

### Layout

```
┌──────────────────────┬──────────────────────────────────┐
│  🔍 Cari nama/nomor  │  [Avatar] Budi                   │
│                      │  62812345678 · Aktif             │
│  [Avatar] Budi    5m │  [Ambil Alih] [Selesai] [Booking]│
│  ● Halo, mau tanya..│──────────────────────────────────│
│                      │                                  │
│  [Avatar] Siti   10m │  [Pelanggan] Halo, mau rental..  │
│  ● Ada HiAce gak?   │                                  │
│                      │  [AI Bot] Halo Kak! Untuk..     │
│  [Avatar] Ahmad  1h  │                                  │
│  Motor Vario..       │  [Admin] Siap Kak, sudah..      │
│                      │                                  │
│                      │──────────────────────────────────│
│                      │  [Ketik balasan...]        [✈️]  │
└──────────────────────┴──────────────────────────────────┘
```

### Panel Kiri — Daftar Percakapan

| Elemen | Keterangan |
|--------|-----------|
| Search | Cari berdasarkan nama atau nomor telepon (debounce 500ms) |
| Avatar | Inisial nama pelanggan dengan gradient orange |
| Nama & Waktu | Nama pelanggan + waktu relatif pesan terakhir |
| Status Dot | Hijau = aktif, Kuning = handover, Abu-abu = ditutup |
| Preview Pesan | Cuplikan pesan terakhir (40 karakter). Prefix "AI:" atau "Anda:" |
| Badge Merah | Jumlah pesan pelanggan yang belum dibaca |

**Limit:** Maksimum 50 percakapan terbaru ditampilkan (diurutkan berdasarkan `last_message_at`).

### Panel Kanan — Detail Chat

**Header:**
- Avatar + nama pelanggan
- Nomor WA + status percakapan
- 3 tombol aksi:

| Tombol | Warna | Fungsi |
|--------|-------|--------|
| **Ambil Alih** | Kuning | Mengubah status ke `handover` — AI dinonaktifkan, admin balas manual. Hanya muncul jika status = `active`. |
| **Selesai** | Hijau | Menutup percakapan (status = `closed`). Reply box akan hilang. |
| **Buat Booking** | Biru | Membuka modal untuk membuat booking intent dari percakapan ini. |

**Area Chat:**
- Bubble putih = pesan pelanggan
- Bubble orange muda (border) = pesan AI Bot
- Bubble orange solid = pesan admin
- Setiap bubble menampilkan label pengirim dan timestamp
- Auto-scroll ke pesan terbaru
- Polling otomatis setiap **60 detik**

**Reply Box:**
- Input teks + tombol kirim
- Pesan yang dikirim disimpan dengan `sender = admin`
- Tombol "Buat Booking" membuka modal konfirmasi

### Modal Buat Booking

Ketika admin klik "Buat Booking":
1. Modal konfirmasi muncul
2. Klik "Buat Booking" → booking intent baru dibuat dengan data dari percakapan
3. Status booking: `pending`
4. Admin bisa melengkapi detail kendaraan dan tanggal di halaman Booking Pipeline

---

## Manajemen Armada

### Kendaraan

**Navigasi:** Sidebar → Manajemen Armada → Kendaraan

#### Tabel

| Kolom | Keterangan |
|-------|-----------|
| Foto | Thumbnail square (fallback avatar jika belum upload) |
| Nama Kendaraan | Bold + deskripsi merek & tahun |
| Kategori | Badge warna: MPV (biru), SUV (kuning), HiAce (hijau), Hatchback (abu), Motor (merah) |
| Harga Mulai | Harga terendah dari tabel `prices`, format Rupiah |
| Plat Nomor | Searchable (hidden by default, toggle untuk tampilkan) |
| Stok | Badge: hijau (>2 unit), kuning (1-2 unit), merah (0 unit) |
| Status | Badge "Tersedia" (hijau) atau "Disewa" (merah) dengan ikon |

**Filter:**
- Kategori (MPV, SUV, HiAce, dll)
- Status ketersediaan (Tersedia / Tidak Tersedia)

**Aksi:**
- **Edit** — Buka form edit
- **Set Disewa / Set Tersedia** — Toggle ketersediaan langsung dari tabel (tanpa buka form)
- **Hapus** — Dengan konfirmasi

#### Form Tambah/Edit

**Section: Informasi Kendaraan**
| Field | Tipe | Keterangan |
|-------|------|-----------|
| Nama Kendaraan | TextInput | Contoh: "Toyota Avanza Veloz 2023" |
| Kategori | Select | MPV, SUV, Hatchback, Sedan, HiAce/Minibus, Motor |
| Merek | TextInput | Toyota, Honda, Suzuki, dll |
| Tahun | TextInput (numeric) | 2010 - tahun depan |
| Nomor Polisi | TextInput | Auto uppercase |

**Section: Status Ketersediaan**
| Field | Tipe | Keterangan |
|-------|------|-----------|
| Tersedia untuk Disewa | Toggle (besar) | Hijau = tersedia, Merah = tidak. AI tidak menawarkan yang merah. |
| Total Unit | TextInput (numeric) | Jumlah unit di armada |

**Section: Foto Kendaraan**
| Field | Tipe | Keterangan |
|-------|------|-----------|
| Upload Foto | FileUpload | Image editor, max 5MB, directory `vehicles/` |

**Section: Fasilitas**
| Field | Tipe | Keterangan |
|-------|------|-----------|
| Fasilitas | CheckboxList (3 kolom) | AC, Audio, USB, Bluetooth, Bagasi Luas, 7/5/15 Seater, Manual/Automatic, Airbag, ABS, Sensor Parkir, Kamera Mundur, dll. Ada fitur **bulk toggle**. |

---

### Harga

**Navigasi:** Sidebar → Manajemen Armada → Harga

#### Tabel

| Kolom | Keterangan |
|-------|-----------|
| Kendaraan | Nama kendaraan (dari relasi `vehicles`) |
| Durasi | Badge: 12 Jam, 24 Jam, Mingguan, Bulanan |
| Harga | Format Rupiah |

**Filter:**
- Kendaraan (select searchable)
- Durasi

#### Form Tambah/Edit

| Field | Tipe | Keterangan |
|-------|------|-----------|
| Kendaraan | Select (searchable) | Pilih dari daftar kendaraan tenant |
| Durasi | Select | 12 Jam, 24 Jam, Mingguan, Bulanan |
| Harga | TextInput (numeric) | Prefix "Rp", suffix ".00" |

---

## Booking Pipeline

**Navigasi:** Sidebar → Booking → Booking

### Tab Filter

Di atas tabel terdapat tab filter yang menampilkan jumlah booking per status:

```
[ Semua (12) ] [ Pending (3) ] [ Dikonfirmasi (5) ] [ Selesai (3) ] [ Dibatalkan (1) ]
```

Setiap tab menampilkan badge jumlah. Tab counts di-cache 30 detik.

### Tabel

| Kolom | Keterangan |
|-------|-----------|
| Nama Customer | Bold + ikon user |
| No. WhatsApp | Copyable (klik untuk salin) |
| Mobil | Nama kendaraan |
| Tanggal Sewa | Format "25 Jun 2026" + deskripsi "s/d 27 Jun 2026" |
| Durasi | Otomatis hitung: "2 hari" |
| Lokasi Jemput | Toggleable (hidden by default) |
| Status | Badge: Pending (kuning), Dikonfirmasi (hijau), Selesai (biru), Dibatalkan (merah) |

### Aksi

| Tombol | Warna | Muncul Jika | Fungsi |
|--------|-------|-------------|--------|
| **Konfirmasi** | Hijau | Status = pending | Ubah status ke `confirmed` + **kirim WA otomatis** ke pelanggan via Fonnte. Pesan berisi detail booking (kendaraan, tanggal, lokasi). |
| **Batalkan** | Merah | Status = pending atau confirmed | Ubah status ke `cancelled` + **kirim WA pembatalan** otomatis ke pelanggan. |
| **Selesai** | Biru | Status = confirmed | Tandai booking selesai (mobil sudah dikembalikan). |
| **Detail** | Abu-abu | Selalu | Buka halaman detail booking lengkap. |

**Notifikasi WhatsApp Otomatis:**

Saat admin klik "Konfirmasi", pelanggan menerima pesan WA:
```
Halo Budi! Booking Anda untuk *Toyota Avanza Veloz 2023* telah *DIKONFIRMASI*.

Detail Sewa:
- Kendaraan: Toyota Avanza Veloz 2023
- Tanggal: 25 Jun 2026 s/d 27 Jun 2026
- Lokasi Jemput: Bandara Juanda

Terima kasih telah mempercayai layanan kami!
```

---

## Prospek / Leads

**Navigasi:** Sidebar → Prospek → Leads

### Tabel

| Kolom | Keterangan |
|-------|-----------|
| Nama | Searchable, sortable |
| Telepon | Searchable, ikon telepon |
| Sumber | Badge: Landing Page (biru), WhatsApp (hijau), Referral (kuning), Lainnya (abu) |
| Status | Badge: Baru (biru), Sudah Dihubungi (kuning), Terkonversi (hijau) |
| Tanggal | Format "22 Jun 2026" |

**Filter:**
- Sumber (Landing Page, WhatsApp, Referral, Lainnya)
- Status (Baru, Sudah Dihubungi, Terkonversi)

### Aksi

| Tombol | Muncul Jika | Fungsi |
|--------|-------------|--------|
| **Hubungi** | Status = new | Ubah status ke `contacted` |
| **Konversi** | Status ≠ converted | Ubah status ke `converted` |
| **Edit** | Selalu | Buka form edit |
| **Hapus** | Selalu | Dengan konfirmasi |

### Form Tambah/Edit

| Field | Tipe | Keterangan |
|-------|------|-----------|
| Nama | TextInput | Nama prospek |
| Nomor Telepon | TextInput | Nomor telepon/WA |
| Sumber | Select | Landing Page, WhatsApp, Referral, Lainnya |
| Status | Select | Baru, Sudah Dihubungi, Terkonversi |

---

## Pengaturan

**Navigasi:** Sidebar → Pengaturan → Pengaturan

Halaman ini berisi konfigurasi **Knowledge Base AI** dan **FAQ** yang digunakan AI saat membalas pelanggan via WhatsApp.

### Section: Knowledge Base AI

Data ini akan di-inject ke dalam **System Prompt AI** secara dinamis per tenant.

| Field | Tipe | Keterangan |
|-------|------|-----------|
| **Jam Operasional** | Textarea (4 baris) | Contoh: "Senin-Jumat: 08.00-17.00, Sabtu: 08.00-15.00, Minggu: Tutup" |
| **Lokasi & Titik Jemput** | Textarea (4 baris) | Contoh: "Kantor: Jl. Raya Malang 123. Antar-jemput Surabaya (Rp 50.000)" |
| **Metode Pembayaran** | Textarea (4 baris) | Contoh: "Transfer BCA 1234567890, GoPay, OVO, Cash (DP 50%)" |

### Section: FAQ

Menggunakan **Repeater component** — bisa menambah/hapus/collapse FAQ secara dinamis.

Setiap item FAQ memiliki:
| Field | Tipe | Keterangan |
|-------|------|-----------|
| Pertanyaan | TextInput | Contoh: "Apa syarat rental mobil?" |
| Aktif | Toggle | FAQ non-aktif tidak di-inject ke AI |
| Jawaban | Textarea (3 baris) | Contoh: "KTP asli, SIM A aktif, deposit Rp 500.000" |

**Fitur Repeater:**
- Collapsible — klik header untuk collapse/expand
- Item label menampilkan pertanyaan (mudah identifikasi)
- Tombol "+ Tambah FAQ" untuk menambah item baru
- Hapus item dengan tombol trash

### Tombol Simpan

Tombol **"Simpan Pengaturan"** di kanan bawah menyimpan:
1. Data Knowledge Base ke tabel `tenants` (kolom `operational_hours_text`, `pickup_info`, `payment_methods`)
2. FAQ baru → INSERT ke tabel `faqs`
3. FAQ existing → UPDATE
4. FAQ yang dihapus dari repeater → DELETE dari tabel `faqs`

---

## Multi-Tenancy

### Cara Kerja Isolasi Data

Setiap user terikat ke satu tenant (bisnis rental). Saat user login:

1. Filament membaca `tenant_id` dari user yang login
2. **Semua query** di dashboard otomatis ditambahkan `WHERE tenant_id = ?`
3. User dari **Rental A** hanya bisa melihat dan mengelola data milik **Rental A**
4. User dari **Rental B** tidak bisa mengakses data **Rental A** sama sekali

### URL Tenant

Setelah login, URL dashboard mengikuti format:
```
http://localhost:8000/admin/{nama-tenant}
```

Contoh:
- `http://localhost:8000/admin/rental-jaya` — Dashboard Rental Jaya
- `http://localhost:8000/admin/travel-makmur` — Dashboard Travel Makmur

### Data yang Ter-Isolasi

| Data | Isolasi |
|------|---------|
| Kendaraan (vehicles) | ✅ Per tenant |
| Harga (prices) | ✅ Per tenant |
| FAQ | ✅ Per tenant |
| Percakapan (conversations) | ✅ Per tenant |
| Pesan (messages) | ✅ Per tenant (via conversation) |
| Booking (booking_intents) | ✅ Per tenant |
| Leads | ✅ Per tenant |
| Dashboard stats | ✅ Per tenant |
| Knowledge Base AI | ✅ Per tenant |

### Tenant Switcher

Di pojok kiri atas sidebar, terdapat tenant switcher yang menampilkan:
- **Avatar** — Logo bisnis tenant
- **Nama** — Nama bisnis

Jika user memiliki akses ke lebih dari satu tenant, mereka bisa berpindah antar tenant melalui switcher ini.

---

## Tips Penggunaan

1. **Mulai dari Pengaturan** — Isi Knowledge Base AI terlebih dahulu agar AI bisa menjawab pertanyaan pelanggan dengan benar.
2. **Upload Foto Kendaraan** — Foto yang bagus meningkatkan kepercayaan pelanggan.
3. **Set Harga per Durasi** — Lengkapi semua durasi (12h, 24h, mingguan, bulanan) agar AI bisa memberikan informasi harga yang lengkap.
4. **Monitor Inbox Secara Berkala** — Cek badge merah di Inbox Chat untuk pesan yang belum dibaca.
5. **Konfirmasi Booking Segera** — Booking pending yang dikonfirmasi cepat = pelanggan puas.
6. **Gunakan Handover untuk Kasus Khusus** — Jika AI tidak bisa menangani pertanyaan kompleks, ambil alih percakapan dan balas manual.
