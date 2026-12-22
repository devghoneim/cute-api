<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cute_api_feedback', function (Blueprint $table) {
            $table->id();
            $table->string('endpoint_id', 64)->index();
            $table->string('version', 64);
            $table->string('kind', 12);
            $table->string('author');
            $table->text('body');
            $table->timestamp('created_at');
            $table->timestamp('resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cute_api_feedback');
    }
};
