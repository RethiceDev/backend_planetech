<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            if (!Schema::hasColumn('commandes', 'quartier')) {
                $table->string('quartier')->nullable()->after('nom');
            }
            if (!Schema::hasColumn('commandes', 'whatsapp')) {
                $table->string('whatsapp', 50)->nullable()->after('telephone');
            }
            if (Schema::hasColumn('commandes', 'email')) {
                $table->string('email')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            if (Schema::hasColumn('commandes', 'quartier')) {
                $table->dropColumn('quartier');
            }
            if (Schema::hasColumn('commandes', 'whatsapp')) {
                $table->dropColumn('whatsapp');
            }
        });
    }
};