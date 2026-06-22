<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BookingIntent;
use App\Models\Conversation;
use App\Models\Faq;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Price;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class KyraDemoSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::create([
            'name' => 'Rental Jaya',
            'business_type' => 'rental_car',
            'whatsapp_number' => '625922428154',
            'operational_hours' => [
                'monday' => ['open' => '08:00', 'close' => '17:00'],
                'tuesday' => ['open' => '08:00', 'close' => '17:00'],
                'wednesday' => ['open' => '08:00', 'close' => '17:00'],
                'thursday' => ['open' => '08:00', 'close' => '17:00'],
                'friday' => ['open' => '08:00', 'close' => '17:00'],
                'saturday' => ['open' => '08:00', 'close' => '15:00'],
            ],
            'address' => 'Jl. Raya Malang No. 123, Surabaya',
            'subscription_plan' => 'pro',
            'is_active' => true,
        ]);

        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Ashlah',
            'email' => 'ashlah@kyraai.id',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        $vehicles = [
            ['name' => 'Toyota Avanza Veloz 2023', 'category' => 'mpv', 'brand' => 'Toyota', 'year' => 2023, 'plate_number' => 'N 1234 AB', 'stock_total' => 3, 'facilities' => ['AC', 'Audio', 'USB', 'Bluetooth', '7 Seater', 'Bagasi Luas', 'Transmisi Manual', 'Airbag']],
            ['name' => 'Honda Brio RS 2022', 'category' => 'hatchback', 'brand' => 'Honda', 'year' => 2022, 'plate_number' => 'N 5678 CD', 'stock_total' => 2, 'facilities' => ['AC', 'Audio', 'USB', 'Bluetooth', '5 Seater', 'Transmisi Automatic', 'Power Steering']],
            ['name' => 'HiAce Commuter 2023', 'category' => 'hiace', 'brand' => 'Toyota', 'year' => 2023, 'plate_number' => 'N 9012 EF', 'stock_total' => 1, 'facilities' => ['AC', 'Audio', 'USB', '15 Seater', 'Bagasi Luas', 'Transmisi Automatic']],
            ['name' => 'Honda Vario 160', 'category' => 'motorcycle', 'brand' => 'Honda', 'year' => 2023, 'plate_number' => 'N 3456 GH', 'stock_total' => 5, 'facilities' => ['Helm 2', 'Jas Hujan']],
        ];

        foreach ($vehicles as $vData) {
            $vehicle = Vehicle::create(array_merge($vData, ['tenant_id' => $tenant->id]));

            $durations = [
                '12h' => match ($vData['category']) { 'mpv' => 150000, 'hatchback' => 120000, 'suv' => 200000, 'sedan' => 180000, 'hiace' => 350000, 'motorcycle' => 50000, default => 150000 },
                '24h' => match ($vData['category']) { 'mpv' => 250000, 'hatchback' => 200000, 'suv' => 350000, 'sedan' => 300000, 'hiace' => 600000, 'motorcycle' => 80000, default => 250000 },
                'weekly' => match ($vData['category']) { 'mpv' => 1500000, 'hatchback' => 1200000, 'suv' => 2000000, 'sedan' => 1800000, 'hiace' => 3500000, 'motorcycle' => 450000, default => 1500000 },
                'monthly' => match ($vData['category']) { 'mpv' => 5000000, 'hatchback' => 4000000, 'suv' => 7000000, 'sedan' => 6000000, 'hiace' => 12000000, 'motorcycle' => 1500000, default => 5000000 },
            ];

            foreach ($durations as $type => $price) {
                Price::create(['tenant_id' => $tenant->id, 'vehicle_id' => $vehicle->id, 'duration_type' => $type, 'price' => $price]);
            }
        }

        Faq::insert([
            ['id' => (string) \Illuminate\Support\Str::uuid(), 'tenant_id' => $tenant->id, 'question' => 'Apa syarat rental mobil?', 'answer' => 'Syarat rental: KTP asli, SIM A aktif, dan deposit Rp 500.000.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) \Illuminate\Support\Str::uuid(), 'tenant_id' => $tenant->id, 'question' => 'Apakah bisa antar-jemput kendaraan?', 'answer' => 'Ya, kami menyediakan layanan antar-jemput di area Surabaya dengan biaya tambahan Rp 50.000.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) \Illuminate\Support\Str::uuid(), 'tenant_id' => $tenant->id, 'question' => 'Bagaimana kebijakan pembatalan?', 'answer' => 'Pembatalan H-1 tanpa biaya. Pembatalan hari-H dikenakan 50% dari biaya rental.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) \Illuminate\Support\Str::uuid(), 'tenant_id' => $tenant->id, 'question' => 'Apakah termasuk driver?', 'answer' => 'Harga belum termasuk driver. Tambahan driver Rp 150.000/hari (belum termasuk makan).', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $conversations = [
            ['phone' => '6281234567890', 'name' => 'Budi', 'status' => 'active', 'messages' => [
                ['sender' => 'customer', 'content' => 'Halo, saya mau tanya rental Avanza berapa ya?'],
                ['sender' => 'ai', 'content' => 'Halo Kak Budi! Untuk Toyota Avanza 2023 kami punya beberapa paket:\n- 12 Jam: Rp 150.000\n- 24 Jam: Rp 250.000\n- Mingguan: Rp 1.500.000\n\nMau pilih paket yang mana?'],
                ['sender' => 'customer', 'content' => 'Mau yang 24 jam dong, untuk tanggal 25-26 Juni bisa?'],
                ['sender' => 'ai', 'content' => 'Baik Kak, untuk tanggal 25-26 Juni Toyota Avanza masih tersedia. Mau diantar ke lokasi atau ambil di kantor kami?'],
            ]],
            ['phone' => '6289876543210', 'name' => 'Siti', 'status' => 'active', 'messages' => [
                ['sender' => 'customer', 'content' => 'Ada HiAce gak? Mau rombongan 12 orang'],
                ['sender' => 'ai', 'content' => 'Halo Kak Siti! Kami punya HiAce Commuter 2023 kapasitas 15 seat. Untuk rental:\n- 12 Jam: Rp 350.000\n- 24 Jam: Rp 600.000\n\nMau booking untuk tanggal berapa?'],
            ]],
            ['phone' => '6285551234567', 'name' => 'Ahmad', 'status' => 'closed', 'messages' => [
                ['sender' => 'customer', 'content' => 'Motor Vario masih ada?'],
                ['sender' => 'ai', 'content' => 'Ada Kak! Honda Vario 160 tersedia.\n- 12 Jam: Rp 50.000\n- 24 Jam: Rp 80.000\n\nMinat yang mana?'],
                ['sender' => 'customer', 'content' => 'Oke 24 jam ya, besok ambil'],
                ['sender' => 'ai', 'content' => 'Siap Kak Ahmad, sudah kami catat. Silakan datang ke kantor kami besok dengan KTP dan SIM C ya. Terima kasih!'],
            ]],
        ];

        foreach ($conversations as $cData) {
            $conv = Conversation::create([
                'tenant_id' => $tenant->id,
                'customer_phone' => $cData['phone'],
                'customer_name' => $cData['name'],
                'status' => $cData['status'],
                'last_message_at' => now(),
            ]);

            foreach ($cData['messages'] as $mData) {
                Message::create([
                    'conversation_id' => $conv->id,
                    'sender' => $mData['sender'],
                    'content' => $mData['content'],
                    'message_type' => 'text',
                ]);
            }
        }

        BookingIntent::create([
            'conversation_id' => Conversation::first()->id,
            'tenant_id' => $tenant->id,
            'customer_name' => 'Budi',
            'customer_phone' => '6281234567890',
            'vehicle_name' => 'Toyota Avanza 2023',
            'start_date' => '2026-06-25',
            'end_date' => '2026-06-26',
            'pickup_location' => 'Surabaya',
            'status' => 'pending',
        ]);

        Lead::insert([
            ['id' => (string) \Illuminate\Support\Str::uuid(), 'tenant_id' => $tenant->id, 'phone' => '6281122334455', 'name' => 'Diana', 'source' => 'landing_page', 'status' => 'new', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) \Illuminate\Support\Str::uuid(), 'tenant_id' => $tenant->id, 'phone' => '6289988776655', 'name' => 'Rudi', 'source' => 'whatsapp', 'status' => 'contacted', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) \Illuminate\Support\Str::uuid(), 'tenant_id' => $tenant->id, 'phone' => '6287766554433', 'name' => 'Maya', 'source' => 'referral', 'status' => 'converted', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
