<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jobs_meta', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('query');
            $table->unsignedInteger('requested_count')->default(10);
            $table->enum('status', ['queued', 'running', 'completed', 'failed'])->default('queued');
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('jobs_meta');
    }
};