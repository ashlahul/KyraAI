<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->text('operational_hours_text')->nullable()->after('operational_hours');
            $table->text('pickup_info')->nullable()->after('address');
            $table->text('payment_methods')->nullable()->after('pickup_info');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['operational_hours_text', 'pickup_info', 'payment_methods']);
        });
    }
};
