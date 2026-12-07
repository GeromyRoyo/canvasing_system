<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canvass_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('canvass_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->decimal('price', 12, 2);
            $table->decimal('distance_km', 8, 3)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['canvass_id', 'store_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canvass_selections');
    }
};
