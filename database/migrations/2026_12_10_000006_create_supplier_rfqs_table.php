<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_rfqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('canvassing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('rfq_no', 60)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->date('deadline');
            $table->string('status', 20)->default('sent')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['canvassing_request_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_rfqs');
    }
};
