<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bill;
use Inertia\Inertia;

class ReceivableController extends Controller
{
    /** Filtros aceitos pelo módulo (lista, resumo e exportação usam os mesmos). */
    private const FILTER_KEYS = [
        'search', 'status', 'category', 'contract',
        'due_date_start', 'due_date_end', 'paid_at_start', 'paid_at_end',
        'payment_method', 'recipient', 'min_amount', 'max_amount', 'sales_service_id',
    ];

    public const STATUS_LABELS = [
        'pending' => 'A receber',
        'partially_paid' => 'Pago parcialmente',
        'overdue' => 'Atrasado',
        'paid' => 'Pago',
        'cancelled' => 'Cancelado',
    ];

    public function index(Request $request)
    {
        // Garante o status "vencido" atualizado mesmo sem o agendamento (cron) rodando
        \App\Services\Finance\LateCharges::refreshStatuses();

        $filters = $this->resolveFilters($request);
        $query = $this->filteredQuery($filters)->with(['client', 'salesService', 'proposal']);

        $chargeSettings = \App\Services\Finance\LateCharges::settings();
        $receivables = (clone $query)->orderBy('due_date', 'asc')->orderBy('id')->paginate(20)->withQueryString()
            ->through(function ($bill) use ($chargeSettings) {
                // Encargos calculados para hoje (multa + juros) — usados na tela e como sugestão na baixa
                $bill->charges = \App\Services\Finance\LateCharges::for($bill, null, $chargeSettings);
                return $bill;
            });

        // KPIs operacionais (mês atual / hoje): respeitam busca, forma de pagamento, recebedor, categoria e contrato,
        // mas não o período nem o status escolhidos (têm período próprio no título do card).
        $baseKpiQuery = $this->filteredQuery(array_merge($filters, [
            'status' => '', 'due_date_start' => '', 'due_date_end' => '', 'paid_at_start' => '', 'paid_at_end' => '',
            'min_amount' => '', 'max_amount' => '',
        ]));

        $currentMonth = date('m');
        $currentYear = date('Y');

        $kpis = [
            'total_pending' => (clone $baseKpiQuery)->whereIn('status', ['pending', 'partially_paid'])
                ->whereMonth('due_date', $currentMonth)
                ->whereYear('due_date', $currentYear)
                ->sum(\Illuminate\Support\Facades\DB::raw("amount - COALESCE(CASE WHEN status = 'partially_paid' THEN paid_amount END, 0)")),

            'total_paid' => (clone $baseKpiQuery)->where('status', 'paid')
                ->whereMonth('paid_at', $currentMonth)
                ->whereYear('paid_at', $currentYear)
                ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(paid_amount, amount + COALESCE(interest_amount, 0))')),

            'total_overdue' => (clone $baseKpiQuery)->where('status', 'overdue')
                ->sum('amount'),

            'received_today' => (clone $baseKpiQuery)->where('status', 'paid')
                ->whereDate('paid_at', date('Y-m-d'))
                ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(paid_amount, amount + COALESCE(interest_amount, 0))')),

            'due_today' => (clone $baseKpiQuery)->whereIn('status', ['pending', 'partially_paid'])
                ->whereDate('due_date', date('Y-m-d'))
                ->sum('amount'),

            'total_interest' => (clone $baseKpiQuery)->where('status', 'paid')
                ->sum('interest_amount'),
        ];

        return Inertia::render('Finance/Receivable/Index', [
            'filters' => $filters,
            'receivables' => $receivables,
            'kpis' => $kpis,
            'summary' => $this->summary($this->filteredQuery($filters)),
            'bankAccounts' => \App\Models\BankAccount::where('is_active', true)->orderBy('name')->get(),
            'chargeSettings' => $chargeSettings,
            'paymentMethods' => $this->paymentMethodOptions(),
            'categories' => \App\Services\Contracts\ProposalBillGenerator::CATEGORY_LABELS,
        ]);
    }

    /** Limite de linhas do PDF (o dompdf usa ~0,25 MB por linha). Excel não tem limite. */
    private const PDF_MAX_ROWS = 1000;

    /**
     * Relatório de recebíveis com exatamente os filtros da tela.
     * ?format=pdf → PDF; padrão → Excel (.xlsx formatado).
     */
    public function export(Request $request)
    {
        \App\Services\Finance\LateCharges::refreshStatuses();

        $filters = $this->resolveFilters($request);
        $query = $this->filteredQuery($filters)->with(['client', 'proposal'])->orderBy('due_date')->orderBy('id');
        $summary = $this->summary($this->filteredQuery($filters));
        $categories = \App\Services\Contracts\ProposalBillGenerator::CATEGORY_LABELS;
        $filtersText = $this->describeFilters($filters, $categories);
        $money = fn ($v) => number_format((float) $v, 2, ',', '.');
        $stamp = now()->format('Y-m-d-His');

        if ($request->query('format') === 'pdf') {
            try {
                return $this->buildPdf($query, $summary, $filtersText, $categories, $money, $stamp);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Erro ao gerar PDF de recebíveis', ['exception' => $e]);

                return back()->with('error', 'Não foi possível gerar o PDF: ' . $e->getMessage() . '. Tente a exportação em Excel ou reduza o período.');
            }
        }

        return response($this->buildXlsx($query, $summary, $filtersText, $categories, $money), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"relatorio-recebiveis-{$stamp}.xlsx\"",
            'Cache-Control' => 'max-age=0, no-cache, no-store',
        ]);
    }

    /** PDF do relatório, limitado ao que cabe na memória do servidor. */
    private function buildPdf($query, array $summary, string $filtersText, array $categories, callable $money, string $stamp)
    {
        // O dompdf mantém o documento inteiro na memória: pede mais memória/tempo se o servidor permitir
        if ($this->bytes(ini_get('memory_limit')) !== -1 && $this->bytes(ini_get('memory_limit')) < 512 * 1048576) {
            @ini_set('memory_limit', '512M');
        }
        @set_time_limit(300);

        $limit = $this->bytes(ini_get('memory_limit'));
        $fit = $limit === -1 ? self::PDF_MAX_ROWS : (int) floor(($limit - memory_get_usage(true) - 48 * 1048576) / (300 * 1024));
        $maxRows = max(50, min(self::PDF_MAX_ROWS, $fit));

        $rows = [];
        foreach ((clone $query)->limit($maxRows)->get() as $bill) {
            $rows[] = $this->reportRow($bill, $categories, $money);
        }

        $logo = null;
        $logoPath = public_path('images/logo-relatorio.jpg'); // JPEG: não exige a extensão GD do PHP
        if (is_file($logoPath) && is_readable($logoPath)) {
            $logo = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.receivables', [
            'rows' => $rows,
            'summary' => $summary,
            'filtersText' => $filtersText,
            'generatedAt' => now()->format('d/m/Y H:i'),
            'truncated' => $summary['count'] > count($rows),
            'logo' => $logo,
            'money' => $money,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("relatorio-recebiveis-{$stamp}.pdf");
    }

    /** Converte valores do php.ini ("128M", "1G", "-1") em bytes. */
    private function bytes($value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1073741824,
            'm' => $n * 1048576,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /** Planilha Excel formatada: cabeçalho, resumo, tabela com filtro, zebrado, moeda/data reais e totais. */
    private function buildXlsx($query, array $summary, string $filtersText, array $categories, callable $money): string
    {
        $green = '5A6B46';
        $light = 'F3F4F6';
        $x = new \App\Support\SimpleXlsx('Recebíveis');
        $brl = '"R$" #,##0.00;[Red]-"R$" #,##0.00';
        $cols = ['Cliente', 'CPF', 'Contrato', 'Descrição', 'Categoria', 'Parcela', 'Vencimento', 'Forma de pagamento',
            'Recebedor', 'Valor', 'Juros/Mora', 'Valor pago', 'Data pagamento', 'Status'];
        $last = \App\Support\SimpleXlsx::col(count($cols) - 1);
        $x->setWidths([34, 16, 12, 40, 18, 9, 13, 24, 18, 15, 13, 15, 15, 14]);

        // Cabeçalho
        $x->addRow([['v' => 'RELATÓRIO DE RECEBÍVEIS', 's' => $x->style(['bold' => true, 'size' => 16, 'color' => 'FFFFFF', 'fill' => $green, 'indent' => 1, 'align' => 'left'])]]
            + array_fill(1, count($cols) - 1, ['s' => $x->style(['fill' => $green])]), 32);
        $x->merge("A1:{$last}1");
        $x->addRow([['v' => 'Gerado em ' . now()->format('d/m/Y \à\s H:i'), 's' => $x->style(['italic' => true, 'size' => 9, 'color' => '6B7280', 'indent' => 1, 'align' => 'left'])]], 18);
        $x->merge("A2:{$last}2");
        $x->addRow([['v' => 'Filtros: ' . $filtersText, 's' => $x->style(['size' => 9, 'color' => '374151', 'fill' => $light, 'wrap' => true, 'indent' => 1, 'align' => 'left'])]]
            + array_fill(1, count($cols) - 1, ['s' => $x->style(['fill' => $light])]), 30);
        $x->merge("A3:{$last}3");
        $x->addRow([], 8);

        // Resumo (6 blocos de 2 colunas mescladas, exceto o primeiro)
        $label = $x->style(['bold' => true, 'size' => 8, 'color' => '6B7280', 'fill' => $light, 'border' => 'thin', 'align' => 'center']);
        $cards = [
            ['Parcelas', $summary['count'], '1F2937', '0'],
            ['Valor total', (float) $summary['total_amount'], '1F2937', $brl],
            ['Recebido', (float) $summary['received'], '059669', $brl],
            ['A receber (no prazo)', (float) $summary['open'], 'B45309', $brl],
            ['Atrasado', (float) $summary['overdue'], 'DC2626', $brl],
            ['Juros/Mora', (float) $summary['interest'], '7C3AED', $brl],
        ];
        $spans = [[0, 1], [2, 3], [4, 6], [7, 8], [9, 10], [11, 13]]; // colunas ocupadas por bloco
        $labels = [];
        $values = [];
        foreach ($cards as $i => [$text, $val, $color, $fmt]) {
            [$from, $to] = $spans[$i];
            $vs = $x->style(['bold' => true, 'size' => 14, 'color' => $color, 'border' => 'thin', 'align' => 'center', 'numFmt' => $fmt]);
            for ($c = $from; $c <= $to; $c++) {
                $labels[$c] = ['v' => $c === $from ? mb_strtoupper($text) : null, 's' => $label];
                $values[$c] = ['v' => $c === $from ? $val : null, 's' => $vs];
            }
            $x->merge(\App\Support\SimpleXlsx::col($from) . '5:' . \App\Support\SimpleXlsx::col($to) . '5');
            $x->merge(\App\Support\SimpleXlsx::col($from) . '6:' . \App\Support\SimpleXlsx::col($to) . '6');
        }
        $x->addRow($labels, 18);
        $x->addRow($values, 28);
        $x->addRow([], 10);

        // Tabela
        $head = $x->style(['bold' => true, 'size' => 10, 'color' => 'FFFFFF', 'fill' => $green, 'border' => 'thin', 'borderColor' => '4A5939', 'align' => 'center', 'wrap' => true]);
        $headerRow = $x->addRow(array_map(fn ($c) => ['v' => $c, 's' => $head], $cols), 26);

        $statusColor = ['paid' => '059669', 'overdue' => 'DC2626', 'pending' => 'B45309', 'partially_paid' => '0284C7', 'cancelled' => '6B7280'];
        $st = [];
        foreach ([0, 1] as $z) {
            $fill = $z ? ['fill' => 'F9FAFB'] : [];
            $st[$z] = [
                'text' => $x->style($fill + ['border' => 'thin']),
                'wrap' => $x->style($fill + ['border' => 'thin', 'wrap' => true]),
                'center' => $x->style($fill + ['border' => 'thin', 'align' => 'center']),
                'date' => $x->style($fill + ['border' => 'thin', 'align' => 'center', 'numFmt' => 'dd/mm/yyyy']),
                'money' => $x->style($fill + ['border' => 'thin', 'numFmt' => $brl]),
            ];
            foreach ($statusColor as $k => $color) {
                $st[$z]['status_' . $k] = $x->style($fill + ['border' => 'thin', 'align' => 'center', 'bold' => true, 'color' => $color]);
            }
        }

        $first = $headerRow + 1;
        $n = 0;
        $sum = ['valor' => 0.0, 'juros' => 0.0, 'pago' => 0.0];
        $query->chunk(500, function ($bills) use ($x, $st, $categories, $money, &$n, &$sum) {
            foreach ($bills as $bill) {
                $r = $this->reportRow($bill, $categories, $money);
                $s = $st[$n % 2];
                $sum['valor'] += $r['valor_num'];
                $sum['juros'] += $r['juros_num'];
                $sum['pago'] += $r['pago_num'] ?? 0;
                $x->addRow([
                    ['v' => $r['cliente'], 's' => $s['text']],
                    ['v' => $r['cpf'], 's' => $s['center']],
                    ['v' => $r['contrato'], 's' => $s['center']],
                    ['v' => $r['descricao'], 's' => $s['text']],
                    ['v' => $r['categoria'], 's' => $s['text']],
                    ['v' => $r['parcela'], 's' => $s['center']],
                    ['date' => $r['vencimento_raw'], 's' => $s['date']],
                    ['v' => $r['forma'], 's' => $s['text']],
                    ['v' => $r['recebedor'], 's' => $s['text']],
                    ['v' => $r['valor_num'], 's' => $s['money']],
                    ['v' => $r['juros_num'], 's' => $s['money']],
                    ['v' => $r['pago_num'], 's' => $s['money']],
                    ['date' => $r['pagamento_raw'], 's' => $s['date']],
                    ['v' => $r['status'], 's' => $s['status_' . $r['status_key']] ?? $s['center']],
                ], 18);
                $n++;
            }
        });

        if ($n === 0) {
            $row = $x->addRow([['v' => 'Nenhuma parcela encontrada para os filtros selecionados.', 's' => $x->style(['italic' => true, 'color' => '6B7280', 'align' => 'center', 'border' => 'thin'])]], 24);
            $x->merge("A{$row}:{$last}{$row}");

            return $x->toString();
        }

        // Totais com SUBTOTAL: acompanham o autofiltro do Excel
        $end = $first + $n - 1;
        $tl = $x->style(['bold' => true, 'fill' => 'E8EDE1', 'border' => 'total']);
        $tm = $x->style(['bold' => true, 'fill' => 'E8EDE1', 'border' => 'total', 'numFmt' => $brl]);
        $total = [['v' => "TOTAL ({$n} parcelas)", 's' => $tl]];
        for ($c = 1; $c < count($cols); $c++) {
            $total[$c] = ['s' => $tl];
        }
        foreach (['J' => 'valor', 'K' => 'juros', 'L' => 'pago'] as $letter => $k) {
            $idx = ord($letter) - 65;
            $total[$idx] = ['f' => "SUBTOTAL(9,{$letter}{$first}:{$letter}{$end})", 'v' => round($sum[$k], 2), 's' => $tm];
        }
        $totalRow = $x->addRow($total, 22);
        $x->merge("A{$totalRow}:I{$totalRow}");

        $x->freeze('A' . $first);
        $x->autoFilter("A{$headerRow}:{$last}{$end}");

        return $x->toString();
    }

    /** Uma linha do relatório (mesmo conteúdo no Excel e no PDF). */
    private function reportRow(Bill $bill, array $categories, callable $money): array
    {
        $date = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '';
        $isPaid = in_array($bill->status, ['paid', 'partially_paid'], true);

        return [
            'cliente' => $bill->client?->nome,
            'cpf' => $bill->client?->cpf,
            'contrato' => $bill->proposal?->contract_number,
            'descricao' => $bill->description,
            'categoria' => $categories[$bill->category] ?? $bill->category,
            'parcela' => $bill->installment_number ? $bill->installment_number . '/' . $bill->total_installments : '',
            'vencimento' => $date($bill->due_date),
            'forma' => $bill->payment_method,
            'recebedor' => $bill->recipient === 'proprietario' ? 'Proprietário' : ($bill->recipient === 'comercializadora' ? 'Comercializadora' : ''),
            'valor' => $money($bill->amount),
            'juros' => $money($bill->interest_amount),
            'pago' => $isPaid ? $money($bill->paid_amount ?? ($bill->amount + ($bill->interest_amount ?? 0))) : '',
            'data_pagamento' => $date($bill->paid_at),
            'status' => self::STATUS_LABELS[$bill->status] ?? $bill->status,
            'status_key' => $bill->status,
            // valores "crus" para o Excel (números e datas reais)
            'valor_num' => round((float) $bill->amount, 2),
            'juros_num' => round((float) ($bill->interest_amount ?? 0), 2),
            'pago_num' => $isPaid ? round((float) ($bill->paid_amount ?? ($bill->amount + ($bill->interest_amount ?? 0))), 2) : null,
            'vencimento_raw' => $bill->due_date ? \Carbon\Carbon::parse($bill->due_date)->toDateString() : null,
            'pagamento_raw' => $bill->paid_at ? \Carbon\Carbon::parse($bill->paid_at)->toDateString() : null,
        ];
    }

    /**
     * Normaliza os filtros da requisição. Sem nenhum filtro na URL (primeiro acesso),
     * o padrão é o vencimento no mês atual. Valor vazio = sem restrição.
     */
    private function resolveFilters(Request $request): array
    {
        $filters = [];
        foreach (self::FILTER_KEYS as $key) {
            $value = $request->query($key);
            $filters[$key] = is_string($value) ? trim($value) : ($value ?? '');
        }

        $hasAnyFilter = collect(self::FILTER_KEYS)->contains(fn ($k) => $request->query->has($k));
        if (!$hasAnyFilter) {
            $filters['due_date_start'] = date('Y-m-01');
            $filters['due_date_end'] = date('Y-m-t');
        }

        return $filters;
    }

    /** Aplica os filtros. Única fonte da verdade para lista, resumo e exportação. */
    private function filteredQuery(array $f)
    {
        $query = Bill::query();

        // Status: "A receber" inclui as parcelas pagas parcialmente; sem status, canceladas ficam de fora
        switch ($f['status'] ?? '') {
            case 'pending':
                $query->whereIn('status', ['pending', 'partially_paid']);
                break;
            case 'paid':
            case 'overdue':
            case 'cancelled':
            case 'partially_paid':
                $query->where('status', $f['status']);
                break;
            default:
                $query->where('status', '!=', 'cancelled');
        }

        if (($f['search'] ?? '') !== '') {
            $search = $f['search'];
            $digits = preg_replace('/\D/', '', $search);
            $query->where(function ($q) use ($search, $digits) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($qc) use ($search, $digits) {
                        $qc->where('nome', 'like', "%{$search}%")->orWhere('cpf', 'like', "%{$search}%");
                        if (strlen($digits) >= 3) {
                            // CPF digitado sem pontuação
                            $qc->orWhereRaw("REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), '/', '') like ?", ["%{$digits}%"]);
                        }
                    })
                    ->orWhereHas('proposal', fn ($qp) => $qp->where('contract_number', 'like', "%{$search}%"));
            });
        }

        if (($f['contract'] ?? '') !== '') {
            $contract = $f['contract'];
            $query->where(function ($q) use ($contract) {
                $q->whereHas('proposal', fn ($qp) => $qp->where('contract_number', 'like', "%{$contract}%"));
                if (ctype_digit($contract)) {
                    $q->orWhere('sales_service_id', (int) $contract);
                }
            });
        }

        if (($f['category'] ?? '') !== '') {
            $query->where('category', $f['category']);
        }
        if (($f['due_date_start'] ?? '') !== '') {
            $query->whereDate('due_date', '>=', $f['due_date_start']);
        }
        if (($f['due_date_end'] ?? '') !== '') {
            $query->whereDate('due_date', '<=', $f['due_date_end']);
        }
        if (($f['paid_at_start'] ?? '') !== '') {
            $query->whereDate('paid_at', '>=', $f['paid_at_start']);
        }
        if (($f['paid_at_end'] ?? '') !== '') {
            $query->whereDate('paid_at', '<=', $f['paid_at_end']);
        }
        if (($f['payment_method'] ?? '') !== '') {
            $query->where('payment_method', $f['payment_method']);
        }
        if (($f['recipient'] ?? '') !== '') {
            $f['recipient'] === 'none'
                ? $query->where(fn ($q) => $q->whereNull('recipient')->orWhere('recipient', ''))
                : $query->where('recipient', $f['recipient']);
        }
        if (is_numeric($f['min_amount'] ?? null)) {
            $query->where('amount', '>=', (float) $f['min_amount']);
        }
        if (is_numeric($f['max_amount'] ?? null)) {
            $query->where('amount', '<=', (float) $f['max_amount']);
        }
        if (ctype_digit((string) ($f['sales_service_id'] ?? ''))) {
            $query->where('sales_service_id', (int) $f['sales_service_id']);
        }

        return $query;
    }

    /** Totais do resultado filtrado (todas as páginas). */
    private function summary($query): array
    {
        $row = (clone $query)->selectRaw("
            COUNT(*) AS cnt,
            COALESCE(SUM(amount), 0) AS total_amount,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN COALESCE(paid_amount, amount + COALESCE(interest_amount, 0))
                              WHEN status = 'partially_paid' THEN COALESCE(paid_amount, 0) ELSE 0 END), 0) AS received,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN amount
                              WHEN status = 'partially_paid' THEN amount - COALESCE(paid_amount, 0) ELSE 0 END), 0) AS open_amount,
            COALESCE(SUM(CASE WHEN status = 'overdue' THEN amount ELSE 0 END), 0) AS overdue,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN COALESCE(interest_amount, 0) ELSE 0 END), 0) AS interest
        ")->first();

        return [
            'count' => (int) $row->cnt,
            'total_amount' => round((float) $row->total_amount, 2),
            'received' => round((float) $row->received, 2),
            'open' => round((float) $row->open_amount, 2),
            'overdue' => round((float) $row->overdue, 2),
            'interest' => round((float) $row->interest, 2),
        ];
    }

    /** Formas de pagamento reais (cadastro + as já usadas nas parcelas). */
    private function paymentMethodOptions(): array
    {
        return \App\Models\PaymentMethod::pluck('name')
            ->merge(Bill::whereNotNull('payment_method')->where('payment_method', '!=', '')->distinct()->pluck('payment_method'))
            ->map(fn ($n) => trim($n) === '' ? null : $n)
            ->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    private function describeFilters(array $f, array $categories): string
    {
        $d = fn ($v) => \Carbon\Carbon::parse($v)->format('d/m/Y');
        $parts = [];
        if ($f['due_date_start'] || $f['due_date_end']) $parts[] = 'Vencimento ' . ($f['due_date_start'] ? $d($f['due_date_start']) : '...') . ' a ' . ($f['due_date_end'] ? $d($f['due_date_end']) : '...');
        if ($f['paid_at_start'] || $f['paid_at_end']) $parts[] = 'Pagamento ' . ($f['paid_at_start'] ? $d($f['paid_at_start']) : '...') . ' a ' . ($f['paid_at_end'] ? $d($f['paid_at_end']) : '...');
        $parts[] = 'Status: ' . ($f['status'] === 'pending' ? 'A receber' : (self::STATUS_LABELS[$f['status']] ?? 'Todos (exceto cancelados)'));
        if ($f['category']) $parts[] = 'Categoria: ' . ($categories[$f['category']] ?? $f['category']);
        if ($f['payment_method']) $parts[] = 'Forma: ' . $f['payment_method'];
        if ($f['recipient']) $parts[] = 'Recebedor: ' . ($f['recipient'] === 'proprietario' ? 'Proprietário' : ($f['recipient'] === 'comercializadora' ? 'Comercializadora' : 'Sem recebedor'));
        if ($f['contract']) $parts[] = 'Contrato: ' . $f['contract'];
        if ($f['search']) $parts[] = 'Busca: ' . $f['search'];
        if ($f['min_amount'] !== '' || $f['max_amount'] !== '') $parts[] = 'Valor ' . ($f['min_amount'] ?: '0') . ' a ' . ($f['max_amount'] ?: '...');

        return implode(' | ', $parts);
    }

    public function bulkPayGlobal(Request $request)
    {
        $validated = $request->validate([
            'bill_ids' => 'required|array|min:1',
            'bill_ids.*' => 'exists:bills,id',
            'paid_at' => 'required_if:mode,single|date',
            'payment_method' => 'required|string',
            'mode' => 'required|string|in:single,individual',
            'bill_dates' => 'required_if:mode,individual|array',
            'global_paid_amount' => 'nullable|numeric',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
        ]);

        $bills = Bill::whereIn('id', $validated['bill_ids'])->get();
        $globalPaidAmount = $validated['global_paid_amount'] ?? null;

        $chargeSettings = \App\Services\Finance\LateCharges::settings();

        \Illuminate\Support\Facades\DB::transaction(function () use ($bills, $validated, $globalPaidAmount, $chargeSettings) {
            $totalOriginal = $bills->sum(function($b) { return $b->amount + ($b->interest_amount ?? 0); });
            $remainingGlobal = $globalPaidAmount;

            foreach ($bills->values() as $index => $bill) {
                if ($bill->status === 'paid') continue;

                $originalBillAmount = $bill->amount + ($bill->interest_amount ?? 0);
                
                if ($globalPaidAmount !== null) {
                    if ($index === $bills->count() - 1) {
                        $finalPaidAmount = $remainingGlobal;
                    } else {
                        $ratio = $totalOriginal > 0 ? ($globalPaidAmount / $totalOriginal) : 0;
                        $finalPaidAmount = round($originalBillAmount * $ratio, 2);
                        $remainingGlobal -= $finalPaidAmount;
                    }
                } else {
                    $finalPaidAmount = $originalBillAmount;
                }

                $paidAt = ($validated['mode'] === 'single') 
                    ? $validated['paid_at'] 
                    : ($validated['bill_dates'][$bill->id] ?? now()->toDateString());
                
                if ($globalPaidAmount === null) {
                    // Sem valor informado: valor da parcela + encargos de atraso na data do pagamento (se ativado)
                    $charges = $chargeSettings['auto_apply'] ? \App\Services\Finance\LateCharges::for($bill, $paidAt, $chargeSettings)['total'] : 0;
                    $finalPaidAmount = round($bill->amount + max((float) ($bill->interest_amount ?? 0), $charges), 2);
                }

                $interestAmount = ($finalPaidAmount > $bill->amount) ? ($finalPaidAmount - $bill->amount) : 0;

                $bill->update([
                    'status' => 'paid',
                    'paid_at' => $paidAt,
                    'paid_amount' => $finalPaidAmount,
                    'interest_amount' => $interestAmount,
                    'payment_method' => $validated['payment_method'],
                    'bank_account_id' => $validated['bank_account_id'] ?? null,
                ]);
            }
        });

        return redirect()->back()->with('success', count($bills) . ' parcelas foram baixadas com sucesso!');
    }
}
