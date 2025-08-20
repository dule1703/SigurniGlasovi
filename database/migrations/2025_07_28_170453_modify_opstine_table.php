<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('opstine', function (Blueprint $table) {
            $table->dropForeign(['okrug_id']);
            $table->dropColumn(['okrug_id', 'created_at', 'updated_at']);
        });
    }

    public function down(): void {
        Schema::table('opstine', function (Blueprint $table) {
            $table->foreignId('okrug_id')->constrained('okruzi')->onDelete('cascade');
            $table->timestamps();
        });
    }
};
