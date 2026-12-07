<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A plain indexed column (instead of a foreign key constraint) keeps
        // the migration compatible with SQLite's limited ALTER TABLE support.
        Schema::table('canvasses', function (Blueprint $table) {
            $table->unsignedBigInteger('canvass_request_id')->nullable()->after('item_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('canvasses', function (Blueprint $table) {
            $table->dropColumn('canvass_request_id');
        });
    }
};
