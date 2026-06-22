@props(['class' => ''])

<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-white']) }}>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-24 sm:py-32 lg:py-40">
        <div class="mx-auto max-w-2xl text-center">
            <h1 class="text-4xl font-bold tracking-tight text-gray-900 sm:text-6xl">
                Admin Rental 24 Jam Tanpa Gaji?
            </h1>
            <p class="mt-6 text-lg leading-8 text-gray-600">
                KyraAI balas chat customer, catat booking, dan follow-up otomatis via WhatsApp. Setup 1 hari, langsung jalan.
            </p>
            <div class="mt-10 flex items-center justify-center gap-x-6">
                <a href="https://wa.me/625922428154?text=Halo%20KyraAI%2C%20saya%20ingin%20coba%20demo%20gratis%20untuk%20bisnis%20rental%20mobil%20saya" class="rounded-full bg-green-500 px-8 py-3 text-base font-semibold text-white shadow-sm hover:bg-green-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-500 transition-colors duration-200">
                    Coba Demo Gratis
                </a>
            </div>
            
            <!-- WhatsApp Mockup -->
            <div class="mt-16 max-w-2xl mx-auto">
                <div class="relative rounded-2xl bg-gray-900 p-6 shadow-xl">
                    <div class="flex items-center space-x-2 mb-4">
                        <div class="w-3 h-3 rounded-full bg-red-500"></div>
                        <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                        <div class="w-3 h-3 rounded-full bg-green-500"></div>
                    </div>
                    <div class="space-y-3">
                        <div class="flex justify-start">
                            <div class="max-w-xs rounded-2xl rounded-br-none bg-green-100 p-4 text-sm text-gray-800">
                                Halo, saya tertarik dengan mobil Avanza tahun 2022. Bisa kasih info harga sewanya?
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <div class="max-w-xs rounded-2xl rounded-bl-none bg-green-500 p-4 text-sm text-white">
                                Selamat siang! Untuk Avanza 2022, kami menawarkan harga:
                                • 12 jam: Rp 350.000
                                • 24 jam: Rp 450.000
                                • Mingguan: Rp 2.500.000
                                Mau booking sekarang?
                            </div>
                        </div>
                        <div class="flex justify-start">
                            <div class="max-w-xs rounded-2xl rounded-br-none bg-green-100 p-4 text-sm text-gray-800">
                                Iya, saya mau booking untuk tanggal 15 Juni 2026.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>