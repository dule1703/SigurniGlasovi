<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('nosioci_glasova', function (Blueprint $table) {
            $table->id();
            $table->string('ime_prezime');
            $table->enum('tip', ['Nosilac', 'Ima nosioca', 'Nije nosilac']);
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('nosioci_glasova');
    }
};
