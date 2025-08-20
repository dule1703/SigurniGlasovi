<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('poverenici', function (Blueprint $table) {
            $table->id();
            $table->string('ime');
            $table->string('prezime');
            $table->string('jmbg')->unique();
            $table->string('adresa')->nullable();
            $table->string('telefon')->nullable();
            $table->string('email')->nullable();
            $table->date('datum_rodj')->nullable();
            $table->string('biraliste')->nullable();
            $table->string('username')->unique();
            $table->string('password');
            $table->enum('nivo', ['admin', 'okrug', 'opstina']);
            $table->foreignId('poverenistvo_id')->constrained('poverenistvo')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('poverenici');
    }
};
