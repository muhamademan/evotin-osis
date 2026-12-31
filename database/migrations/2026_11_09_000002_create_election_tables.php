<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('number')->unique();
            $table->string('chair_name', 100);
            $table->string('vice_name', 100);
            $table->string('classes', 150)->nullable();
            $table->text('vision');
            $table->json('missions');
            $table->string('color', 7);
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        // Token disimpan dalam bentuk hash HMAC-SHA256, bukan teks asli.
        Schema::create('voter_tokens', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->string('batch', 40)->index();
            $table->timestamp('used_at')->nullable()->index();
            $table->timestamps();
        });

        // Tabel suara SENGAJA tidak menyimpan token, waktu, maupun ID berurutan
        // agar suara tidak bisa dicocokkan kembali dengan pemilihnya (asas rahasia).
        Schema::create('votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('candidate_id')->constrained()->restrictOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50)->index();
            $table->string('description', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('voter_tokens');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('settings');
    }
};
