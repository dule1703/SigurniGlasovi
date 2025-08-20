<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('poverenici', function (Blueprint $table) {
            // prilagodi tip ako je drugačiji kod tebe
            $table->string('jmbg', 13)->nullable()->change();
            $table->date('datum_rodj')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('poverenici', function (Blueprint $table) {
            $table->string('jmbg', 13)->nullable(false)->change();
            $table->date('datum_rodj')->nullable(false)->change();
        });
    }
};
