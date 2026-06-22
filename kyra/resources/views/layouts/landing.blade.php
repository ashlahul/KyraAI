<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KyraAI - Admin Rental 24 Jam Tanpa Gaji</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="font-sans bg-white text-gray-900">
    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200 py-4 px-4 md:px-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex justify-between items-center">
                <!-- Logo -->
                <div class="flex items-center">
                    <span class="text-xl font-bold text-green-600">KyraAI</span>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex space-x-8">
                    <a href="#features" class="font-medium hover:text-green-600 transition-colors">Fitur</a>
                    <a href="#pricing" class="font-medium hover:text-green-600 transition-colors">Harga</a>
                    <a href="#faq" class="font-medium hover:text-green-600 transition-colors">FAQ</a>
                </div>
                
                <!-- CTA Button -->
                <div class="hidden md:block">
                    <a href="https://wa.me/625922428154?text=Halo%20KyraAI%2C%20saya%20ingin%20coba%20demo%20gratis%20untuk%20bisnis%20rental%20mobil%20saya" 
                       class="bg-green-600 hover:bg-green-700 text-white font-medium px-6 py-2 rounded-lg transition-colors duration-200">
                        Coba Demo
                    </a>
                </div>
                
                <!-- Mobile menu button -->
                <div class="md:hidden">
                    <button @click="open = !open" class="text-gray-700 focus:outline-none">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Mobile Menu -->
            <div x-show="open" class="md:hidden mt-4 pb-4">
                <div class="flex flex-col space-y-3">
                    <a href="#features" class="font-medium hover:text-green-600 transition-colors">Fitur</a>
                    <a href="#pricing" class="font-medium hover:text-green-600 transition-colors">Harga</a>
                    <a href="#faq" class="font-medium hover:text-green-600 transition-colors">FAQ</a>
                    <a href="https://wa.me/625922428154?text=Halo%20KyraAI%2C%20saya%20ingin%20coba%20demo%20gratis%20untuk%20bisnis%20rental%20mobil%20saya" 
                       class="bg-green-600 hover:bg-green-700 text-white font-medium px-6 py-2 rounded-lg transition-colors duration-200 text-center">
                        Coba Demo
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 md:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <span class="text-xl font-bold text-green-400">KyraAI</span>
                    <p class="text-gray-400 text-sm mt-2">Solusi AI untuk bisnis rental mobil & travel</p>
                </div>
                <div class="flex space-x-4">
                    <a href="#" class="text-gray-400 hover:text-white transition-colors">Privacy Policy</a>
                    <a href="#" class="text-gray-400 hover:text-white transition-colors">Terms of Service</a>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-6 text-center text-gray-500 text-sm">
                © 2026 KyraAI. All rights reserved.
            </div>
        </div>
    </footer>

    <script>
        // Alpine.js initialization
        document.addEventListener('alpine:init', () => {
            Alpine.data('navbar', () => ({
                open: false,
                
                init() {
                    // Close mobile menu when clicking outside
                    document.addEventListener('click', (e) => {
                        if (this.open && !e.target.closest('[x-data]')) {
                            this.open = false;
                        }
                    });
                }
            }));
        });
    </script>
</body>
</html>