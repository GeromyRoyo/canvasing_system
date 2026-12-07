<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canvass_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('canvass_id')->constrained()->cascadeOnDelete();
            $table->foreignId('head_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 20);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['canvass_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canvass_approvals');
    }
};
