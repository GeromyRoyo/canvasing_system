<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abstracts_of_canvass', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('rfq_id')->constrained()->restrictOnDelete();
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->string('award_type', 20)->default('single');
            $table->text('recommendation')->nullable();
            $table->text('justification')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('abstract_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('abstract_id')->constrained('abstracts_of_canvass')->cascadeOnDelete();
            $table->foreignId('rfq_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('selected_quotation_item_id')
                ->nullable()
                ->constrained('quotation_items')
                ->nullOnDelete();
            $table->decimal('lowest_price', 12, 2)->nullable();
            $table->decimal('lowest_compliant_price', 12, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['abstract_id', 'rfq_item_id']);
        });

        Schema::create('supplier_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('abstract_id')->constrained('abstracts_of_canvass')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->decimal('award_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['abstract_id', 'supplier_id']);
        });

        Schema::create('supplier_award_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_award_id')->constrained()->cascadeOnDelete();
            $table->foreignId('abstract_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total', 15, 2);
            $table->timestamps();

            $table->index('supplier_award_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_award_items');
        Schema::dropIfExists('supplier_awards');
        Schema::dropIfExists('abstract_items');
        Schema::dropIfExists('abstracts_of_canvass');
    }
};
