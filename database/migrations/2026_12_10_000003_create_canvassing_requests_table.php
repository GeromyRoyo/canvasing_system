<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canvassing_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->text('purpose');
            $table->string('status', 40)->default('processed')->index();
            $table->date('quotation_deadline')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('quotations_received_at')->nullable();
            $table->string('report_no', 60)->nullable()->unique();
            $table->timestamp('report_generated_at')->nullable();
            $table->timestamp('report_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canvassing_requests');
    }
};
