<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decharge_items', function (Blueprint $table) { // remplacez par le nom exact de votre table
            $table->enum('etat', ['neuf', 'partiellement_utilise', 'vieux', 'defectueux'])
                  ->nullable()
                  ->change();
        });
    }

    public function down(): void
    {
        Schema::table('decharge_items', function (Blueprint $table) {
            $table->enum('etat', ['neuf', 'partiellement_utilise', 'vieux', 'defectueux'])
                  ->nullable(false)
                  ->change();
        });
    }
};
