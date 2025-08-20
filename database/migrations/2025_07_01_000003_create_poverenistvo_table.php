<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('poverenistvo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opstina_id')->constrained('opstine')->onDelete('cascade');
            $table->foreignId('okrug_id')->constrained('okruzi')->onDelete('cascade');
            $table->enum('tip', ['opštinsko', 'okružno']);
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('poverenistvo');
    }
};
