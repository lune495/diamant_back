@extends('pdf.layouts.layout-export2')
@section('title', "Situation Generale")
@section('content')

<h3 class="situation-heading">Situation Generale du {{$derniere_date_fermeture}} au {{$current_date}}</h3>

<div class="table-container">
    <!-- Tableau de gauche (RECETTE) -->
    <div class="table-wrapper left">
        <h4>RECETTE</h4>
        <table class="custom-table">
            <tr>
                <th>DESIGNATION</th>
                <th>MONTANT</th>
            </tr>

            {{$montant_total = 0}}
            {{$remise = 0}}

            @foreach($data as $sum)
                @php
                    $remise += $sum->total_remise;
                @endphp
            @endforeach

            @foreach($data as $sum)
                {{$montant_total = $montant_total + $sum->total_prix }}
                <tr>
                    <td>
                        <center>{{ \App\Models\Outil::toUpperCase($sum->designation) }}</center>
                    </td>
                    <td>
                        {{ \App\Models\Outil::formatPrixToMonetaire($sum->total_prix - $sum->total_remise, false, false) }}
                    </td>
                </tr>
            @endforeach

            <tr>
                <td>PHARMACIE</td>
                <td>
                    {{$pharmacie ? \App\Models\Outil::formatPrixToMonetaire($pharmacie, false, false) : 0}}
                </td>
            </tr>

            <tr>
                <td colspan="2"> 
                    <div>
                        <p class="badge" style="line-height:15px;">Total</p>
                        <p style="line-height:5px;text-align:center">
                            {{ \App\Models\Outil::formatPrixToMonetaire($montant_total + ($pharmacie ? $pharmacie : 0) - $remise, false, false) }}
                        </p>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Tableau de droite (DEPENSE) -->
    <div class="table-wrapper left">
        <h4>DEPENSE</h4>
        <table class="custom-table">
            <tr>
                <th>Nature</th>
                <th>MONTANT</th>
            </tr>

            {{$montant_total_depense = 0}}

            @foreach($depenses as $dep)
                {{$montant_total_depense = $montant_total_depense + $dep->montant }}
                <tr>
                    <td>
                        <center>{{ \App\Models\Outil::toutEnMajuscule($dep->nom) }}</center>
                    </td>
                    <td>
                        <center>{{$dep->montant}}</center>
                    </td>
                </tr>
            @endforeach

            <tr>
                <td colspan="2">
                    <div>
                        <p class="badge" style="line-height:15px;">Total</p>
                        <p style="line-height:5px;text-align:center">
                            {{ \App\Models\Outil::formatPrixToMonetaire($montant_total_depense, false, false) }}
                        </p>
                    </div>
                </td>
            </tr>

            <tr class="colorful-row">
                <td colspan="2" style="padding-top: 10px; font-size: 15px">
                    <p>Solde Caisse :</p>
                    <p style="font-weight: bold; font-size: 20px">
                        {{ \App\Models\Outil::formatPrixToMonetaire($montant_total - $montant_total_depense + ($pharmacie ? $pharmacie : 0) - $remise, false, true) }}
                    </p>
                </td>
            </tr>
        </table>
    </div>
</div>

<!-- Pied de page -->
<div class="footer">
    <div class="signatures">
        <div class="signature-section left">
            <p>Signature du Principal</p>
        </div>

        <div class="signature-section right">
            <p>Signature du Caissier</p>
        </div>
    </div>
</div>

<style>
    .footer {
        text-align: center;
    }

    .signatures {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 10px;
        flex-wrap: nowrap;
    }

    .signature-section {
        border-top: 1px solid #ccc;
        padding-top: 10px;
    }

    .left {
        text-align: left;
        flex: 1;
    }

    .right {
        text-align: right;
        flex: 1;
    }
</style>

@endsection