<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cute_api_users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 254)->unique();
            $table->string('password');
            $table->timestamps();
        });
        Schema::table('cute_api_baselines', function (Blueprint $table) {
            $table->unsignedBigInteger('done_by')->nullable();
            $table->string('done_by_name', 100)->nullable();
            $table->timestamp('done_at')->nullable();
            $table->unsignedInteger('revision')->default(1);
        });
        Schema::table('cute_api_feedback', function (Blueprint $table) {
            $table->unsignedBigInteger('author_id')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cute_api_feedback', function (Blueprint $table) {
            $table->dropColumn(['author_id', 'resolved_by']);
        });
        Schema::table('cute_api_baselines', function (Blueprint $table) {
            $table->dropColumn(['done_by', 'done_by_name', 'done_at', 'revision']);
        });
        Schema::dropIfExists('cute_api_users');
    }
};
