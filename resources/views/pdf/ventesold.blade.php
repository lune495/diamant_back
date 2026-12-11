@extends('pdf.layouts.layout-export2')
@section('title', "PDF Facture Commande")
@section('content')
    <!-- En-tête de la facture -->
    <table style="width: 100%; margin-bottom: 20px; font-size: 12px; border: none;">
        <tr>
            <td style="width: 50%; border: none;">
                <h1 style="font-size: 18px; font-weight: bold; margin-bottom: 5px;">DIAMANT</h1>
                <p style="margin: 0;">Clinique Medical 951 Tivaouane Peulh</p>
                <p style="margin: 0;">Tel: 77 735 62 09 / 76 870 70 30</p>
            </td>
            <td style="width: 50%; text-align: right; border: none;">
                <p style="margin: 0; font-size: 12px;">www.diamant.sn</p>
                <p style="margin: 0; font-size: 12px;">Instagram: @diamant</p>
                <p style="margin: 0; font-size: 12px;">Email: diamant@gmail.com</p>
            </td>
        </tr>
    </table>

    <!-- Informations client -->
    <table style="width: 100%; margin-bottom: 20px; font-size: 12px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <strong>Date:</strong> {{ $created_at_fr }}<br>
                <strong>Client:</strong> 
                {{ $nom_complet ? \App\Models\Outil::premereLettreMajuscule($nom_complet) : "CLIENT DE PASSAGE" }}<br>
                {{ $client ? "Téléphone: " . $client["telephone"] : "" }}<br>
                {{ $client ? "Adresse: " . $client["adresse"] : "" }}
            </td>
            <td style="width: 50%; text-align: right; vertical-align: top;">
                @if ($statut)
                    <span style="color: red; font-size: 20px; font-weight: bold;">ANNULEE</span>
                @endif
                <h2 style="margin: 0; font-size: 16px; font-weight: bold;">Facture N° {{ $numero ? $numero : "FA01" }}</h2>
            </td>
        </tr>
    </table>

    <!-- Tableau des produits -->
    <table style="width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 20px;">
        <thead>
            <tr style="background-color: #f4f4f4; text-align: left;">
                <th style="padding: 8px; border: 1px solid #ddd;">REF.</th>
                <th style="padding: 8px; border: 1px solid #ddd;">DESIGNATION</th>
                <th style="padding: 8px; border: 1px solid #ddd; text-align: center;">QTE</th>
                <th style="padding: 8px; border: 1px solid #ddd; text-align: center;">P.U</th>
                <th style="padding: 8px; border: 1px solid #ddd; text-align: center;">REMISE</th>
                <th style="padding: 8px; border: 1px solid #ddd; text-align: center;">MONTANT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($vente_produits as $vente)
                <tr>
                    <td style="padding: 8px; border: 1px solid #ddd;">{{ $vente["produit"]["code"] ?: "No ref" }}</td>
                    <td style="padding: 8px; border: 1px solid #ddd;">{{ $vente["produit"]["designation"] }}</td>
                    <td style="padding: 8px; text-align: center; border: 1px solid #ddd;">{{ $vente["qte"] }}</td>
                    <td style="padding: 8px; text-align: center; border: 1px solid #ddd;">{{ $vente["prix_vente"] }}</td>
                    <td style="padding: 8px; text-align: center; border: 1px solid #ddd;">{{ $vente["remise"] ?: "-" }}</td>
                    <td style="padding: 8px; text-align: center; border: 1px solid #ddd;">{{ $vente["montant_net"] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totaux -->
    <table style="width: 100%; font-size: 12px; margin-top: 20px;">
        <tr>
            <td style="width: 50%; text-align: left;">
                <p>Arrêtée à la somme de:</p>
                <p style="font-weight: bold;">{{ \App\Models\Outil::convertNumber($montant_ttc != 0 ? $montant_ttc : $montant_avec_remise) }}</p>
            </td>
            <td style="width: 50%; text-align: right;">
                <p><strong>Total HT:</strong> {{ $montant_avec_remise }}</p>
                <p><strong>TVA ({{ $taxe["value"] ?? 0 }}%):</strong> {{ $montant_taxe }}</p>
                <p><strong>Total TTC:</strong> {{ $montant_ttc ?: $montant_avec_remise }}</p>
                <p><strong>Net à payer:</strong> {{ $montant_ttc ?: $montant_avec_remise }}</p>
            </td>
        </tr>
    </table>
@endsection
