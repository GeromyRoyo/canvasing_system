<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('contact_person');
            $table->string('email')->unique();
            $table->string('phone', 40);
            $table->string('address');
            $table->string('city')->default('Urdaneta City');
            $table->string('province')->default('Pangasinan');
            $table->string('categories')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->boolean('is_demo')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('supplier_id')
                ->nullable()
                ->after('role')
                ->constrained('suppliers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::dropIfExists('suppliers');
    }
};
