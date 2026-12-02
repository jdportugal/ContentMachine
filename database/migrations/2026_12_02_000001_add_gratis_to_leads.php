<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Vídeo 100% gratuito" (organic posts, Dec 2026): a lead asked for through the campaign link carries
 * the campaign (gratis); confirming the email from the ready email gives the video clean (oferta_em).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('gratis', 40)->nullable();
            $table->timestamp('gratis_confirmado_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn(['gratis', 'gratis_confirmado_em']));
    }
};
