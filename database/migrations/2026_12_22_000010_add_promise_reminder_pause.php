<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('collection_promises', function (Blueprint $table): void {
            $table->boolean('reminders_paused')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('collection_promises', function (Blueprint $table): void {
            $table->dropColumn('reminders_paused');
        });
    }
};
