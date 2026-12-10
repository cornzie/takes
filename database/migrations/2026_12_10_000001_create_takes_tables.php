<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('takes', function (Blueprint $table) {
            $table->id();
            $table->string('body', 140);
            $table->unsignedTinyInteger('spice')->nullable();
            $table->unsignedInteger('hot')->default(0);
            $table->unsignedInteger('cold')->default(0);
            $table->timestamps();
        });

        // Who wrote which take. Kept apart from `takes` so the author is never
        // loaded alongside a take. Never read this table to display anything.
        Schema::create('take_authors', function (Blueprint $table) {
            $table->foreignId('take_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->index()->constrained('users')->cascadeOnDelete();
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->foreignId('take_id')->constrained()->cascadeOnDelete();
            $table->foreignId('voter_id')->index()->constrained('users')->cascadeOnDelete();
            $table->boolean('agree');
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['take_id', 'voter_id']);
        });

        Schema::create('reveals', function (Blueprint $table) {
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['requester_id', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reveals');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('take_authors');
        Schema::dropIfExists('takes');
    }
};
