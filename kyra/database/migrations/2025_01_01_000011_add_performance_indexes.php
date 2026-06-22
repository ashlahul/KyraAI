<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['sender', 'is_read'], 'idx_messages_sender_read');
            $table->index('created_at', 'idx_messages_created_at');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->index('status', 'idx_conversations_status');
            $table->index('last_message_at', 'idx_conversations_last_msg');
        });

        Schema::table('booking_intents', function (Blueprint $table) {
            $table->index('status', 'idx_booking_intents_status');
            $table->index('created_at', 'idx_booking_intents_created');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->index('status', 'idx_leads_status');
            $table->index('source', 'idx_leads_source');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('idx_messages_sender_read');
            $table->dropIndex('idx_messages_created_at');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('idx_conversations_status');
            $table->dropIndex('idx_conversations_last_msg');
        });

        Schema::table('booking_intents', function (Blueprint $table) {
            $table->dropIndex('idx_booking_intents_status');
            $table->dropIndex('idx_booking_intents_created');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('idx_leads_status');
            $table->dropIndex('idx_leads_source');
        });
    }
};
