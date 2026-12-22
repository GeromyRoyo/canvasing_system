<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canvassing_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('canvassing_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('canvassing_request_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_quotation_item_id')->nullable()->constrained('supplier_quotation_items')->nullOnDelete();
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 14, 2);
            $table->boolean('is_lowest')->default(false);
            $table->text('selection_reason')->nullable();
            $table->foreignId('selected_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['canvassing_request_id', 'canvassing_request_item_id'], 'selection_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canvassing_selections');
    }
};
