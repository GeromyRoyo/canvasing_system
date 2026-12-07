<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('purchase_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->date('rfq_date');
            $table->dateTime('deadline');
            $table->text('delivery_requirements')->nullable();
            $table->string('payment_terms')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'created_at']);
        });

        Schema::create('rfq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_request_item_id')->constrained()->restrictOnDelete();
            $table->string('item_name');
            $table->text('specifications')->nullable();
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 30);
            $table->timestamps();

            $table->index('rfq_id');
        });

        Schema::create('rfq_suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('invited');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['rfq_id', 'supplier_id']);
            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_suppliers');
        Schema::dropIfExists('rfq_items');
        Schema::dropIfExists('rfqs');
    }
};
