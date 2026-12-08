<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commande_items', function (Blueprint $table) {
            if (!Schema::hasColumn('commande_items', 'sur_devis')) {
                $table->boolean('sur_devis')->default(false)->after('total_ligne');
            }
        });
    }

    public function down(): void
    {
        Schema::table('commande_items', function (Blueprint $table) {
            if (Schema::hasColumn('commande_items', 'sur_devis')) {
                $table->dropColumn('sur_devis');
            }
        });
    }
};