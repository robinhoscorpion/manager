<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Taxa de manutenção automática (configurada por produto):
 * - Contratos de janeiro a junho: vencimento no mês "first_half_month" do mesmo ano (padrão dezembro).
 * - Contratos de julho a dezembro: vencimento no mês "second_half_month" do ano seguinte (padrão junho).
 * O dia do vencimento continua em maintenance_fee_day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedTinyInteger('maintenance_fee_first_half_month')->default(12)->after('maintenance_fee_day');
            $table->unsignedTinyInteger('maintenance_fee_second_half_month')->default(6)->after('maintenance_fee_first_half_month');
            $table->string('maintenance_fee_payment_method')->nullable()->after('maintenance_fee_second_half_month');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'maintenance_fee_first_half_month',
                'maintenance_fee_second_half_month',
                'maintenance_fee_payment_method',
            ]);
        });
    }
};
