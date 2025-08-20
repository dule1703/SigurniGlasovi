<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('glasaci', function (Blueprint $table) {
            $table->id();
            $table->string('ime');
            $table->string('prezime');
            $table->string('jmbg')->unique();
            $table->string('adresa')->nullable();
            $table->string('telefon')->nullable();
            $table->string('email')->nullable();
            $table->date('datum_rodj')->nullable();
            $table->string('biraliste')->nullable();
            $table->enum('nosilac_glasova_tip', ['Nosilac', 'Ima nosioca', 'Nije nosilac']);
            $table->foreignId('nosilac_glasova_id')->nullable()->constrained('nosioci_glasova')->nullOnDelete();
            $table->foreignId('poverenistvo_id')->constrained('poverenistvo')->onDelete('cascade');
            $table->foreignId('unosio_user_id')->nullable()->constrained('poverenici')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('glasaci');
    }
};
