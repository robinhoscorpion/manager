<?php

namespace App\Services\Contracts;

use App\Models\Bill;
use App\Models\PaymentMethod;
use App\Models\Proposal;
use App\Models\ProposalPayment;
use Carbon\Carbon;

/**
 * Gera as parcelas financeiras (bills) a partir dos pagamentos negociados.
 *
 * Extraído do ProposalController para ser reutilizado pela aprovação da
 * proposta e pelos aditivos de contrato (upgrade / downgrade).
 */
class ProposalBillGenerator
{
    /** Categorias apenas informativas: não geram parcela a receber. */
    public const NON_BILLABLE_CATEGORIES = [
        'credito_contrato_anterior',
    ];

    public const CATEGORY_LABELS = [
        'taxa_contrato' => 'Taxa de Contrato',
        'entrada' => 'Entrada',
        'saldo' => 'Saldo',
        'taxa_manutencao' => 'Taxa de Manutenção',
        'credito_contrato_anterior' => 'Valor Pago no Contrato Anterior',
    ];

    public function __construct(private MaintenanceFeeSchedule $maintenance)
    {
    }

    public static function categoryLabel(?string $category): string
    {
        return self::CATEGORY_LABELS[$category] ?? 'Pagamento';
    }

    /**
     * @param iterable<ProposalPayment>|null $payments  Pagamentos a faturar (padrão: negociação vigente)
     * @param array $extra  Campos extras para cada bill (ex.: version, contract_amendment_id)
     * @param string|null $descriptionSuffix  Sufixo da descrição (ex.: " (Aditivo v2)")
     */
    public function generate(Proposal $proposal, ?iterable $payments = null, array $extra = [], ?string $descriptionSuffix = null): void
    {
        $proposal->loadMissing('product');
        $product = $proposal->product;
        $payments = $payments ?? $proposal->payments()->get();

        $paymentMethodsMap = PaymentMethod::pluck('auto_baixa', 'name')->toArray();
        $bankAccountMap = PaymentMethod::pluck('bank_account_id', 'name')->toArray();
        $recipientMap = PaymentMethod::pluck('recipient', 'name')->toArray();

        foreach ($payments as $payment) {
            if (in_array($payment->category, self::NON_BILLABLE_CATEGORIES, true)) {
                continue;
            }

            // Se for taxa de manutenção e o produto for isento, pula
            if ($payment->category === 'taxa_manutencao' && $product->is_maintenance_exempt) {
                continue;
            }

            for ($i = 0; $i < $payment->installments; $i++) {
                $dueDate = Carbon::parse($payment->start_date)->addMonths($i);

                // Taxa de Manutenção: vencimentos pela configuração do produto, a partir da data do contrato
                if ($payment->category === 'taxa_manutencao') {
                    $dueDate = $this->maintenance->dueDate($product, $proposal->created_at ?? now(), $i);
                }

                $categoryLabel = self::categoryLabel($payment->category);
                $installmentStr = ($i + 1) . '/' . $payment->installments;

                $isAutoBaixa = !empty($paymentMethodsMap[$payment->payment_method]);

                Bill::create(array_merge([
                    'client_id' => $proposal->client_id,
                    'proposal_id' => $proposal->id,
                    'sales_service_id' => $proposal->sales_service_id,
                    'category' => $payment->category,
                    'description' => "{$categoryLabel} - {$installmentStr} - Contrato #{$proposal->contract_number}" . ($descriptionSuffix ?? ''),
                    'amount' => $payment->installment_value,
                    'due_date' => $dueDate,
                    'payment_method' => $payment->payment_method,
                    'bank_account_id' => $bankAccountMap[$payment->payment_method] ?? null,
                    'recipient' => $recipientMap[$payment->payment_method] ?? null,
                    'installment_number' => $i + 1,
                    'total_installments' => $payment->installments,
                    'status' => $isAutoBaixa ? 'paid' : 'pending',
                    'paid_amount' => $isAutoBaixa ? $payment->installment_value : null,
                    'paid_at' => $isAutoBaixa ? $dueDate : null,
                ], $extra));
            }
        }
    }

}
