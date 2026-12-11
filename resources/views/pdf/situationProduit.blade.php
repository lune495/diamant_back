<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">

    <style>
        @page {
            margin: 25px 25px;
        }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            background: #f3f6fb;
            color: #1f2937;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }

        .container {
            padding: 18px;
        }

        .header {
            background: #1d4ed8;
            color: #ffffff;
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 18px;
        }

        .header-title {
            font-size: 22px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 6px 0;
            letter-spacing: 0.5px;
        }

        .header-subtitle {
            font-size: 13px;
            margin: 0;
            color: #dbeafe;
        }

        .date-badge {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 20px;
            padding: 6px 12px;
            margin-bottom: 15px;
            font-weight: bold;
        }

        .summary {
            width: 100%;
            margin-bottom: 18px;
            border-spacing: 8px;
        }

        .summary td {
            width: 25%;
            background: #ffffff;
            border-radius: 10px;
            padding: 13px;
            border: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .summary-label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .summary-value {
            font-size: 18px;
            color: #111827;
            font-weight: bold;
        }

        .summary-blue {
            border-left: 5px solid #2563eb !important;
        }

        .summary-green {
            border-left: 5px solid #16a34a !important;
        }

        .summary-orange {
            border-left: 5px solid #f97316 !important;
        }

        .summary-purple {
            border-left: 5px solid #7c3aed !important;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
        }

        table.report thead tr {
            background: #0f172a;
            color: #ffffff;
        }

        table.report th {
            padding: 10px 8px;
            font-size: 11px;
            text-transform: uppercase;
            border: 1px solid #1e293b;
            text-align: center;
        }

        table.report td {
            padding: 9px 8px;
            border: 1px solid #e5e7eb;
            font-size: 11px;
        }

        table.report tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        table.report tbody tr:nth-child(odd) {
            background: #ffffff;
        }

        .rank {
            width: 35px;
            text-align: center;
            font-weight: bold;
            color: #2563eb;
        }

        .product-name {
            font-weight: bold;
            color: #111827;
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .qty {
            font-weight: bold;
            color: #0f766e;
        }

        .money {
            font-weight: bold;
            color: #166534;
        }

        .stock-good {
            color: #15803d;
            font-weight: bold;
            background: #dcfce7;
            border-radius: 12px;
            padding: 4px 8px;
            display: inline-block;
        }

        .stock-low {
            color: #b45309;
            font-weight: bold;
            background: #fef3c7;
            border-radius: 12px;
            padding: 4px 8px;
            display: inline-block;
        }

        .stock-zero {
            color: #b91c1c;
            font-weight: bold;
            background: #fee2e2;
            border-radius: 12px;
            padding: 4px 8px;
            display: inline-block;
        }

        .total-row {
            background: #1d4ed8 !important;
            color: #ffffff;
            font-weight: bold;
        }

        .total-row td {
            border-color: #1e40af !important;
            font-size: 12px;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #6b7280;
            font-style: italic;
        }

        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #d1d5db;
            color: #6b7280;
            font-size: 10px;
            text-align: right;
        }
    </style>
</head>

<body>
<?php \Carbon\Carbon::setLocale('fr'); ?>

@php
    $totqte = 0;
    $totca = 0;
    $totstock = 0;
    $nombreProduits = count($produits);
@endphp

@foreach($produits as $produit)
    @php
        $totqte += $produit->total_qte ?? 0;
        $totca += $produit->chiffre_affaire ?? 0;
        $totstock += $produit->stock ?? 0;
    @endphp
@endforeach

<div class="container">

    <div class="header">
        <h1 class="header-title">Rapport des ventes par produit</h1>
        <p class="header-subtitle">
            Analyse des quantités vendues, chiffre d'affaires et stock disponible
        </p>
    </div>

    <div class="date-badge">
        Période :
        {{ \Carbon\Carbon::parse($from)->translatedFormat('d F Y') }}
        au
        {{ \Carbon\Carbon::parse($to)->translatedFormat('d F Y') }}
    </div>

    <table class="summary">
        <tr>
            <td class="summary-blue">
                <div class="summary-label">Produits</div>
                <div class="summary-value">{{ $nombreProduits }}</div>
            </td>

            <td class="summary-green">
                <div class="summary-label">Quantité vendue</div>
                <div class="summary-value">{{ number_format($totqte, 0, ',', ' ') }}</div>
            </td>

            <td class="summary-orange">
                <div class="summary-label">Chiffre d'affaires</div>
                <div class="summary-value">{{ number_format($totca, 0, ',', ' ') }}</div>
            </td>

            <td class="summary-purple">
                <div class="summary-label">Stock total</div>
                <div class="summary-value">{{ number_format($totstock, 0, ',', ' ') }}</div>
            </td>
        </tr>
    </table>

    <table class="report">
        <thead>
            <tr>
                <th>#</th>
                <th>Produit</th>
                <th>Stock disponible</th>
                <th>Quantité vendue</th>
                <th>Chiffre d'affaires</th>
            </tr>
        </thead>

        <tbody>
            @forelse($produits as $index => $produit)
                <tr>
                    <td class="rank">{{ $index + 1 }}</td>

                    <td class="product-name">
                        {{ $produit->designation }}
                    </td>

                    <td class="text-center">
                        @php
                            $stock = $produit->stock_disponible ?? 0;
                        @endphp

                        @if($stock <= 0)
                            <span class="stock-zero">{{ number_format($stock, 0, ',', ' ') }}</span>
                        @elseif($stock <= 5)
                            <span class="stock-low">{{ number_format($stock, 0, ',', ' ') }}</span>
                        @else
                            <span class="stock-good">{{ number_format($stock, 0, ',', ' ') }}</span>
                        @endif
                    </td>

                    <td class="text-center qty">
                        {{ number_format($produit->total_qte ?? 0, 0, ',', ' ') }}
                    </td>

                    <td class="text-right money">
                        {{ number_format($produit->chiffre_affaire ?? 0, 2, ',', ' ') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="empty">
                        Aucun produit trouvé pour cette période.
                    </td>
                </tr>
            @endforelse

            <tr class="total-row">
                <td colspan="2" class="text-right">Totaux</td>
                <td class="text-center">{{ number_format($totstock, 0, ',', ' ') }}</td>
                <td class="text-center">{{ number_format($totqte, 0, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($totca, 2, ',', ' ') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Rapport généré le {{ now()->translatedFormat('d F Y à H:i') }}
    </div>

</div>
</body>
</html>