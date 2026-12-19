<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ficha de atendimento configurável: campos que podem ser ocultados no cadastro
 * (Configurações → Ficha de Atendimento) precisam aceitar vazio no banco.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('celular1')->nullable()->change();
            $table->string('estado_civil')->nullable()->default('solteiro')->change();
        });

        Schema::table('sales_services', function (Blueprint $table) {
            $table->string('local')->nullable()->default('hotel')->change();
        });
    }

    public function down(): void
    {
        // Mantém nulos já gravados compatíveis antes de voltar a NOT NULL
        \Illuminate\Support\Facades\DB::table('clients')->whereNull('celular1')->update(['celular1' => '']);
        \Illuminate\Support\Facades\DB::table('clients')->whereNull('estado_civil')->update(['estado_civil' => 'solteiro']);
        \Illuminate\Support\Facades\DB::table('sales_services')->whereNull('local')->update(['local' => 'hotel']);

        Schema::table('clients', function (Blueprint $table) {
            $table->string('celular1')->nullable(false)->change();
            $table->string('estado_civil')->nullable(false)->default('solteiro')->change();
        });

        Schema::table('sales_services', function (Blueprint $table) {
            $table->string('local')->nullable(false)->default('hotel')->change();
        });
    }
};
