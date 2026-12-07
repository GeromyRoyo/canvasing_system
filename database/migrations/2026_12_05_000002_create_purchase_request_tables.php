<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('requestor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('budget_id')->nullable()->constrained()->nullOnDelete();
            $table->date('required_date')->nullable();
            $table->string('purpose');
            $table->text('justification')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->decimal('estimated_total', 15, 2)->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['requestor_id', 'created_at']);
            $table->index('department_id');
        });

        Schema::create('purchase_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
            $table->string('item_name');
            $table->string('category')->nullable();
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 30);
            $table->text('specifications')->nullable();
            $table->decimal('estimated_unit_price', 12, 2)->default(0);
            $table->decimal('estimated_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('purchase_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_items');
        Schema::dropIfExists('purchase_requests');
    }
};
