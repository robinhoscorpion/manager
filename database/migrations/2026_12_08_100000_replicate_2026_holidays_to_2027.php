<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Cria os feriados de 2027 a partir dos de 2026 ao rodar `php artisan migrate` em produção.
 * Idempotente: feriados que já existirem em 2027 (mesmo nome) são mantidos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('holidays:replicate', ['from' => 2026, 'to' => 2027]);
    }

    public function down(): void
    {
        // Não remove: os feriados de 2027 podem ter sido editados manualmente depois.
    }
};
