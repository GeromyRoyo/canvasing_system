<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('canvassing_requests', function (Blueprint $table) {
            $table->decimal('requesting_budget', 14, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('canvassing_requests', function (Blueprint $table) {
            $table->dropColumn('requesting_budget');
        });
    }
};
