<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Recebíveis</title>
    <style>
        @page { margin: 18px 20px 28px 20px; }
        body { font-family: Helvetica, Arial, sans-serif; color: #1f2937; font-size: 8.5px; margin: 0; }
        .header { border-bottom: 2px solid #5A6B46; padding-bottom: 6px; margin-bottom: 8px; }
        .header table { width: 100%; border: none; }
        .header td { border: none; padding: 0; vertical-align: middle; }
        .logo { height: 42px; }
        h1 { margin: 0; font-size: 15px; text-transform: uppercase; letter-spacing: 1px; color: #111827; }
        .muted { color: #6b7280; }
        .filters { background: #f3f4f6; border-radius: 4px; padding: 5px 7px; margin-bottom: 8px; font-size: 8px; color: #374151; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin: 0 -4px 10px -4px; }
        .summary td { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 4px; padding: 5px 7px; width: 16.66%; }
        .summary .label { font-size: 7px; text-transform: uppercase; color: #6b7280; letter-spacing: .5px; }
        .summary .value { font-size: 11px; font-weight: bold; margin-top: 2px; }
        table.list { width: 100%; border-collapse: collapse; }
        table.list th { background: #5A6B46; color: #fff; font-size: 7px; text-transform: uppercase; letter-spacing: .4px; padding: 4px 5px; text-align: left; }
        table.list td { border-bottom: 1px solid #e5e7eb; padding: 3px 5px; vertical-align: top; }
        table.list { table-layout: fixed; }
        table.list tr.z td { background: #fafafa; }
        .c1 { width: 19%; } .c2 { width: 7%; } .c3 { width: 9%; } .c4 { width: 5%; } .c5 { width: 7%; } .c6 { width: 11%; }
        .c7 { width: 9%; } .c8 { width: 7%; } .c9 { width: 6%; } .c10 { width: 7%; } .c11 { width: 7%; } .c12 { width: 6%; }
        .right { text-align: right; white-space: nowrap; }
        .nowrap { white-space: nowrap; }
        .status { font-weight: bold; font-size: 7.5px; text-transform: uppercase; }
        .s-paid { color: #059669; } .s-overdue { color: #dc2626; } .s-pending { color: #b45309; }
        .s-partially_paid { color: #0284c7; } .s-cancelled { color: #6b7280; }
        tfoot td { font-weight: bold; border-top: 2px solid #5A6B46; padding-top: 4px; }
        .notice { margin-top: 6px; color: #b45309; font-size: 8px; }
        .footer { position: fixed; bottom: -16px; left: 0; right: 0; font-size: 7px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <div class="footer">Relatório de Recebíveis · gerado em {{ $generatedAt }}</div>

    <div class="header">
        <table>
            <tr>
                <td>
                    <h1>Relatório de Recebíveis</h1>
                    <div class="muted">Gerado em {{ $generatedAt }}</div>
                </td>
                @if($logo)
                    <td style="text-align: right;"><img src="{{ $logo }}" class="logo" alt="Logo"></td>
                @endif
            </tr>
        </table>
    </div>

    <div class="filters"><strong>Filtros:</strong> {{ $filtersText }}</div>

    <table class="summary">
        <tr>
            <td><div class="label">Parcelas</div><div class="value">{{ $summary['count'] }}</div></td>
            <td><div class="label">Valor total</div><div class="value">R$ {{ $money($summary['total_amount']) }}</div></td>
            <td><div class="label">Recebido</div><div class="value" style="color:#059669">R$ {{ $money($summary['received']) }}</div></td>
            <td><div class="label">A receber</div><div class="value" style="color:#b45309">R$ {{ $money($summary['open']) }}</div></td>
            <td><div class="label">Atrasado</div><div class="value" style="color:#dc2626">R$ {{ $money($summary['overdue']) }}</div></td>
            <td><div class="label">Juros/Mora</div><div class="value" style="color:#7c3aed">R$ {{ $money($summary['interest']) }}</div></td>
        </tr>
    </table>

    {{-- Tabela em blocos: o dompdf usa muito menos memória com várias tabelas pequenas do que com uma tabela gigante --}}
    @php($chunks = array_chunk($rows, 60))
    @forelse($chunks as $ci => $chunk)
        <table class="list">
            <thead>
                <tr>
                    <th class="c1">Cliente</th><th class="c2">Contrato</th><th class="c3">Categoria</th><th class="c4">Parcela</th><th class="c5">Vencimento</th><th class="c6">Forma de pagamento</th>
                    <th class="c7">Recebedor</th><th class="right c8">Valor</th><th class="right c9">Juros/Mora</th><th class="right c10">Valor pago</th><th class="c11">Pagamento</th><th class="c12">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($chunk as $i => $r)
                    <tr class="{{ $i % 2 ? 'z' : '' }}">
                        <td class="c1">{{ $r['cliente'] }}@if($r['cpf']) · {{ $r['cpf'] }}@endif</td>
                        <td class="c2">{{ $r['contrato'] }}</td>
                        <td class="c3">{{ $r['categoria'] }}</td>
                        <td class="c4">{{ $r['parcela'] }}</td>
                        <td class="c5">{{ $r['vencimento'] }}</td>
                        <td class="c6">{{ $r['forma'] }}</td>
                        <td class="c7">{{ $r['recebedor'] }}</td>
                        <td class="right c8">{{ $r['valor'] }}</td>
                        <td class="right c9">{{ $r['juros'] }}</td>
                        <td class="right c10">{{ $r['pago'] }}</td>
                        <td class="c11">{{ $r['data_pagamento'] }}</td>
                        <td class="c12 status s-{{ $r['status_key'] }}">{{ $r['status'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            @if($loop->last)
                <tfoot>
                    <tr>
                        <td colspan="7">Total ({{ $summary['count'] }} parcelas)</td>
                        <td class="right">{{ $money($summary['total_amount']) }}</td>
                        <td class="right">{{ $money($summary['interest']) }}</td>
                        <td class="right">{{ $money($summary['received']) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    @empty
        <table class="list"><tr><td style="text-align:center; padding: 14px;" class="muted">Nenhuma parcela encontrada para os filtros.</td></tr></table>
    @endforelse

    @if($truncated)
        <div class="notice">
            O PDF mostra as primeiras {{ count($rows) }} parcelas de {{ $summary['count'] }}. Os totais acima consideram todas.
            Para a lista completa, use a exportação em Excel ou refine os filtros.
        </div>
    @endif
</body>
</html>
