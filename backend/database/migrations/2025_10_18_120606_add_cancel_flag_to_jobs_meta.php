<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('jobs_meta', function (Blueprint $table) {
            $table->boolean('should_stop')->default(false)->after('error');
        });

        // extend enum to include 'cancelled'
        DB::statement("ALTER TABLE jobs_meta 
            MODIFY status ENUM('queued','running','completed','failed','cancelled') 
            NOT NULL DEFAULT 'queued'");
    }

    public function down(): void
    {
        Schema::table('jobs_meta', function (Blueprint $table) {
            $table->dropColumn('should_stop');
        });

        // revert enum (if needed)
        DB::statement("ALTER TABLE jobs_meta 
            MODIFY status ENUM('queued','running','completed','failed') 
            NOT NULL DEFAULT 'queued'");
    }
};