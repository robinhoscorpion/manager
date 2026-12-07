@php
    $money = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $date = function ($v) {
        if (!$v) return '';
        try { return str_contains($v, '/') ? $v : \Carbon\Carbon::parse($v)->format('d/m/Y'); } catch (\Throwable $e) { return (string) $v; }
    };
    $points = fn ($v) => $v ? number_format((int) $v, 0, ',', '.') : '-';
    $categoryLabels = ['entrada' => 'Entrada', 'saldo' => 'Saldo', 'taxa_contrato' => 'Custo de Contrato', 'taxa_manutencao' => 'Taxa de Manutenção'];
    // Só o tipo genérico (PIX, Boleto Bancário...), sem o destino do dinheiro (ex.: "PIX VENTUS", "Boleto (Manutenção)")
    $methodTypes = \App\Models\PaymentMethod::pluck('type', 'name')->all();
    $methodLabel = function ($name) use ($methodTypes) {
        $n = mb_strtolower((string) $name, 'UTF-8');
        $byName = [
            'cartão de cr' => 'Cartão de Crédito', 'cartao de cr' => 'Cartão de Crédito',
            'cartão de d' => 'Cartão de Débito', 'cartao de d' => 'Cartão de Débito',
            'boleto' => 'Boleto Bancário', 'pix' => 'PIX', 'transfer' => 'Transferência Bancária',
            'ted' => 'Transferência Bancária', 'dinheiro' => 'Dinheiro', 'espécie' => 'Dinheiro',
        ];
        foreach ($byName as $needle => $label) {
            if (str_contains($n, $needle)) return $label;
        }
        $byType = ['credit_card' => 'Cartão de Crédito', 'debit_card' => 'Cartão de Débito', 'pix' => 'PIX',
            'boleto' => 'Boleto Bancário', 'cash' => 'Dinheiro', 'bank_transfer' => 'Transferência Bancária'];
        if (isset($methodTypes[$name], $byType[$methodTypes[$name]])) return $byType[$methodTypes[$name]];

        return trim(preg_replace('/\s*\(.*?\)\s*/', ' ', (string) $name));
    };
    $paymentLine = fn ($p) => sprintf('%dx de %s no %s (Início: %s)', $p->installments, $money($p->installment_value), $methodLabel($p->payment_method), $date($p->start_date));
    $oldProduct = $snapshot['product'] ?? [];
    $duration = fn ($v) => blank($v) ? '-' : (is_numeric($v) ? str_pad((int) $v, 2, '0', STR_PAD_LEFT) . ' anos' : $v);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Aditivo Contratual - {{ $proposal->contract_number }}</title>
<style>
    @page { size: A4 portrait; margin: 15mm; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #000; }
    h1 { text-align: center; font-size: 17px; margin: 0; }
    h2 { text-align: center; font-size: 15px; margin: 6px 0 18px; }
    .mono { font-family: DejaVu Sans Mono, monospace; font-size: 10px; }
    .top { width: 100%; margin-bottom: 8px; }
    .top td { border: none; padding: 0; }
    .intro { margin: 6px 0 14px; line-height: 1.5; }
    table.box { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    table.box th { border: 1px solid #555; padding: 4px; font-size: 11px; background: #f2f2f2; }
    table.box td { border: 1px solid #555; padding: 3px 6px; vertical-align: top; }
    .sign { width: 100%; margin-top: 55px; }
    .sign td { width: 33%; text-align: center; padding: 0 12px; font-size: 10px; }
    .sign div { border-top: 1px solid #000; padding-top: 4px; }
</style>
</head>
<body>
    <h1>Aditivo Contratual de Renegociação</h1>
    <h2>{{ $company }}</h2>

    <table class="top"><tr>
        <td>Contrato: <span class="mono">{{ $proposal->contract_number }}</span>
            &nbsp;&nbsp; Aditivo nº: <span class="mono">{{ str_pad($amendment->to_version - 1, 2, '0', STR_PAD_LEFT) }} ({{ $amendment->type_label }})</span></td>
        <td style="text-align:right">Data: <span class="mono">{{ $amendment->created_at?->format('d/m/Y') }}</span></td>
    </tr></table>

    <p class="intro">Este aditivo substitui as condições antigas de pagamento e produto do contrato acima. As demais cláusulas do contrato original permanecem válidas.</p>

    <table class="box">
        <tr><th colspan="2">DADOS DO PROPRIETÁRIO</th></tr>
        <tr><td><b>Nome:</b> <span class="mono">{{ $client?->nome }}</span></td><td><b>CPF:</b> <span class="mono">{{ $client?->cpf }}</span></td></tr>
        @if ($service?->nome_conjuge)
            <tr><td><b>Co-Proprietário:</b> <span class="mono">{{ $service->nome_conjuge }}</span></td><td><b>CPF:</b> <span class="mono">{{ $service->cpf_conjuge }}</span></td></tr>
        @endif
        <tr><td><b>Celular:</b> <span class="mono">{{ $client?->celular1 }}</span></td><td><b>E-mail:</b> <span class="mono">{{ $client?->email }}</span></td></tr>
    </table>

    <table class="box">
        <tr><th style="width:28%">ITEM</th><th>CONDIÇÃO ANTERIOR</th><th>NOVA CONDIÇÃO</th></tr>
        <tr><td><b>Produto</b></td><td class="mono">{{ $amendment->fromProduct?->name ?? ($oldProduct['name'] ?? '-') }}</td><td class="mono">{{ $amendment->toProduct?->name ?? '-' }}</td></tr>
        <tr><td><b>Pontos</b></td><td class="mono">{{ $points($amendment->old_quantity) }}</td><td class="mono">{{ $points($amendment->new_quantity) }}</td></tr>
        <tr><td><b>Valor Total</b></td><td class="mono">{{ $money($amendment->old_total_value) }}</td><td class="mono">{{ $money($amendment->new_total_value) }}</td></tr>
        <tr><td><b>Duração</b></td><td class="mono">{{ $duration($oldProduct['duration'] ?? null) }}</td><td class="mono">{{ $duration($amendment->toProduct?->duration) }}</td></tr>
    </table>

    <table class="box">
        <tr><th colspan="2">RESUMO FINANCEIRO</th></tr>
        <tr><td><b>Valor já pago:</b> <span class="mono">{{ $money($amendment->paid_amount) }}</span></td><td><b>Crédito aproveitado:</b> <span class="mono">{{ $money($amendment->credit_applied) }}</span></td></tr>
        <tr><td><b>Diferença ({{ $amendment->type_label }}):</b> <span class="mono">{{ $money($amendment->difference_amount) }}</span></td><td><b>Saldo a pagar:</b> <span class="mono">{{ $money($amendment->remaining_amount) }}</span></td></tr>
        <tr><td colspan="2"><b>Custo de contrato:</b> <span class="mono">{{ $amendment->charge_contract_fee ? $money($amendment->contract_fee_amount) : 'Isento' }}</span></td></tr>
    </table>

    <table class="box">
        <tr><th>NOVAS CONDIÇÕES DE PAGAMENTO</th></tr>
        @forelse ($payments as $p)
            <tr><td><b>{{ $categoryLabels[$p->category] ?? ucfirst(str_replace('_', ' ', $p->category)) }}:</b> <span class="mono">{{ $paymentLine($p) }}</span></td></tr>
        @empty
            <tr><td>Sem novas parcelas.</td></tr>
        @endforelse
        <tr><td><b>Observação:</b></td></tr>
    </table>

    <table class="sign"><tr>
        <td><div>Proprietário</div></td>
        <td>@if ($service?->nome_conjuge)<div>Co-Proprietário</div>@endif</td>
        <td><div>{{ $company }}</div></td>
    </tr></table>
</body>
</html>
