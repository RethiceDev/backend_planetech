<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    // Engagement de livraison (décharge d'argent) + conditions particulières
    Schema::table('decharges', function (Blueprint $table) {
        $table->date('date_livraison')->nullable()->after('motif');
        $table->date('date_justificatifs')->nullable()->after('date_livraison');
        $table->text('engagement_notes')->nullable()->after('date_justificatifs');
    });

    // Échéancier de paiement (décharge de matériel)
    Schema::create('decharge_echeances', function (Blueprint $table) {
        $table->id();
        $table->foreignId('decharge_id')->constrained('decharges')->cascadeOnDelete();
        $table->date('date_echeance');
        $table->decimal('montant', 12, 2);
        $table->unsignedSmallInteger('ordre')->default(0);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('decharge_echeances');

    Schema::table('decharges', function (Blueprint $table) {
        $table->dropColumn(['date_livraison', 'date_justificatifs', 'engagement_notes']);
    });
}
};
