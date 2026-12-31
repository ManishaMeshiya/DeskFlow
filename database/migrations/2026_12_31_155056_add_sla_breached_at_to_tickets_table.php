<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('sla_breached_at')->nullable()->after('resolved_at');

            $table->index(['status', 'resolved_at']);
            $table->index(['first_responded_at', 'sla_breached_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['status', 'resolved_at']);
            $table->dropIndex(['first_responded_at', 'sla_breached_at']);
            $table->dropColumn('sla_breached_at');
        });
    }
};
