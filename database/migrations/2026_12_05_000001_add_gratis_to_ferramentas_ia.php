<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The first AI video free for someone not yet registered (user, 2026-12-05): made without changes, with a
 * watermark (marca: the marked copy of the result) that one credit takes off (limpo_em).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ferramentas_ia', function (Blueprint $table) {
            $table->boolean('gratis')->default(false);
            $table->string('marca')->nullable();
            $table->timestamp('limpo_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ferramentas_ia', fn (Blueprint $table) => $table->dropColumn(['gratis', 'marca', 'limpo_em']));
    }
};
