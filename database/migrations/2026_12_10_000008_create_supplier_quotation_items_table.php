<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('canvassing_request_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_product_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_alternative')->default(false);
            $table->string('product_name');
            $table->text('description')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->decimal('available_quantity', 12, 2)->default(0);
            $table->string('delivery_time', 120)->nullable();
            $table->text('specifications')->nullable();
            $table->text('remarks')->nullable();
            $table->decimal('total_price', 14, 2);
            $table->timestamps();

            $table->unique(['supplier_quotation_id', 'canvassing_request_item_id'], 'quotation_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_quotation_items');
    }
};
