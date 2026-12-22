<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('collection_escalations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('collection_case_id')->constrained()->cascadeOnDelete();
            $table->string('level', 20);
            $table->string('reason');
            $table->timestamp('triggered_at');
            $table->timestamps();
            $table->unique(['collection_case_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_escalations');
    }
};
