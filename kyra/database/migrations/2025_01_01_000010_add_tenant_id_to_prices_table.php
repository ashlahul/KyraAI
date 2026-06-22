<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prices', function (Blueprint $table) {
            $table->foreignUuid('tenant_id')->after('id')->nullable()->constrained('tenants')->nullOnDelete();
        });

        // Backfill existing prices with tenant_id from their vehicle
        DB::statement('UPDATE prices SET tenant_id = (SELECT tenant_id FROM vehicles WHERE vehicles.id = prices.vehicle_id)');
    }

    public function down(): void
    {
        Schema::table('prices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
