<?php

namespace App\Services\Contracts;

use App\Models\PaymentMethod;
use App\Models\Product;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Taxa de manutenção automática, calculada a partir da configuração do produto
 * (Configurações > Gestão de Manutenção). Não é negociada na proposta.
 *
 * Regra "semester_based" (Automática por semestre):
 * - Contrato de janeiro a junho  -> 1º vencimento no mês configurado do MESMO ano (padrão 15/dez).
 * - Contrato de julho a dezembro -> 1º vencimento no mês configurado do ano SEGUINTE (padrão 15/jun).
 * Carência (anos) soma ao ano. Parcelas seguintes: +12 meses (anual) ou +6 meses (semestral).
 */
class MaintenanceFeeSchedule
{
    public function applies(?Product $product): bool
    {
        return $product
            && !$product->is_maintenance_exempt
            && (float) $product->maintenance_fee_value > 0
            && (int) ($product->maintenance_fee_installments ?: 0) > 0;
    }

    public function installments(Product $product): int
    {
        return max(1, (int) ($product->maintenance_fee_installments ?: 1));
    }

    public function paymentMethod(Product $product): string
    {
        if (!empty($product->maintenance_fee_payment_method)) {
            return $product->maintenance_fee_payment_method;
        }

        $names = PaymentMethod::orderBy('name')->pluck('name');

        return $names->first(fn ($n) => str_contains(mb_strtolower($n), 'boleto'))
            ?? $names->first()
            ?? 'Boleto';
    }

    /**
     * Vencimento da parcela $i (0 = primeira) para um contrato feito em $contractDate.
     */
    public function dueDate(Product $product, CarbonInterface $contractDate, int $i = 0): Carbon
    {
        $contract = Carbon::parse($contractDate)->startOfDay();
        $delayYears = (int) ($product->maintenance_fee_delay_years ?? 0);
        $day = (int) ($product->maintenance_fee_day ?: 15);
        $stepMonths = $product->maintenance_fee_frequency === 'semestral' ? 6 : 12;

        switch ($product->maintenance_fee_start_rule) {
            case 'contract_anniversary':
            case 'fixed_delay':
                // Mês do contrato + carência (dia fixo configurado)
                $first = $this->dateFor($contract->year + $delayYears, $contract->month, $day);
                break;

            case 'semester_based':
            default:
                $firstHalfMonth = $this->month($product->maintenance_fee_first_half_month, 12);
                $secondHalfMonth = $this->month($product->maintenance_fee_second_half_month, 6);

                if ($contract->month <= 6) {
                    $first = $this->dateFor($contract->year + $delayYears, $firstHalfMonth, $day);
                } else {
                    $first = $this->dateFor($contract->year + 1 + $delayYears, $secondHalfMonth, $day);
                }
                break;
        }

        if ($i === 0) {
            return $first;
        }

        $target = $first->copy()->startOfMonth()->addMonths($i * $stepMonths);

        return $this->dateFor($target->year, $target->month, $day);
    }

    /**
     * Linha de pagamento (proposal_payments) da manutenção, para constar na negociação
     * e nos documentos (contrato/proposta). As parcelas são geradas pela configuração.
     */
    public function paymentLine(Product $product, CarbonInterface $contractDate): ?array
    {
        if (!$this->applies($product)) {
            return null;
        }

        $installments = $this->installments($product);
        $value = round((float) $product->maintenance_fee_value, 2);

        return [
            'category' => 'taxa_manutencao',
            'payment_method' => $this->paymentMethod($product),
            'installments' => $installments,
            'installment_value' => $value,
            'total_value' => round($value * $installments, 2),
            'start_date' => $this->dueDate($product, $contractDate)->toDateString(),
        ];
    }

    private function dateFor(int $year, int $month, int $day): Carbon
    {
        $date = Carbon::create($year, $month, 1)->startOfDay();

        return $date->day(min($day, $date->daysInMonth));
    }

    private function month($value, int $default): int
    {
        $m = (int) $value;

        return ($m >= 1 && $m <= 12) ? $m : $default;
    }
}
