<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('collection_followups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('collection_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 30)->default('phone');
            $table->string('outcome', 40);
            $table->text('notes')->nullable();
            $table->dateTime('followed_up_at');
            $table->dateTime('next_followup_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_followups');
    }
};
