<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <style>
            @page { margin: 0cm; }
            body {
                margin: 0 0.7cm 1cm 0.6cm;
                font: 16pt/1.5 'Raleway','Cambria', sans-serif;
                font-weight: 300;
                color: black;
                text-align: center;
            }
            table { border-collapse: collapse; width: 100%; margin-bottom: 4px; }
            td { font-size: 0.75em; padding: 2px 4px; }
            td.g { text-align: left; }
            td.d { text-align: right; white-space: nowrap; }
            .bloc { margin-top: 14px; font-size: 15px; }
            .titre-bloc { font-size: 13px; font-weight: bold; text-align: left; border-bottom: 1px dashed #000; padding-bottom: 2px; margin-bottom: 4px; }
            .sous-total td { font-weight: bold; border-top: 1px dotted #000; }
        </style>
    </head>
    <body>
        <section style="font-size: 20px;">
            <header style="margin-top: 50px">TICKET GROUPÉ</header>
            <div style="margin-top: 10px">
                <img src="{{asset('app-assets/assets/images/logo_diamant_2.png')}}" style="width: 180px;">
            </div>
            <div style="margin:10px 0">Clinique Medical 951 Tivaouane Peulh</div>
            <div style="margin:10px 0">TEL : 77 735 62 09 / Fax: 76 870 70 30</div>
            ************************
            <div style="margin:10px 0">Date d'impression : {{ now()->format('d/m/Y H:i') }}</div>
            <div style="margin:7px 0">
                Patient(e) : {{ \App\Models\Outil::toUpperCase(($patient->prenom ?? '') . ' ' . ($patient->nom ?? '')) }}
            </div>
            <div style="margin:7px 0">{{ $services->count() }} tickets regroupés</div>
            ************************
        </section>

        @foreach($services as $service)
        <section class="bloc">
            <div class="titre-bloc">
                {{ $service->module->nom ?? '' }} — Vente N°{{ $service->id }}<br>
                <span style="font-weight: normal">{{ \Carbon\Carbon::parse($service->created_at)->format('d/m/Y H:i') }} · Dr {{ $service->medecin->nom ?? 'NEANT' }}</span>
            </div>
            <table>
                <tbody>
                    @foreach($service->element_services as $element_service)
                    <tr>
                        <td class="g">{{ $element_service->type_service->nom ?? '' }}</td>
                        <td class="d">{{ \App\Models\Outil::formatPrixToMonetaire($element_service->type_service->prix ?? 0, false, false) }}</td>
                    </tr>
                    @endforeach
                    @if(!empty($service->taux_assurance))
                    <tr>
                        <td class="g">Assurance {{ $service->assurance_nom }} ({{ $service->taux_assurance }}%)</td>
                        <td class="d">- {{ \App\Models\Outil::formatPrixToMonetaire($service->montant_assurance, false, false) }}</td>
                    </tr>
                    <tr>
                        <td class="g">Part patient ({{ 100 - $service->taux_assurance }}%)</td>
                        <td class="d">{{ \App\Models\Outil::formatPrixToMonetaire($service->brut_calcule - $service->montant_assurance, false, false) }}</td>
                    </tr>
                    @endif
                    @if(!empty($service->remise))
                    <tr>
                        <td class="g">Remise</td>
                        <td class="d">- {{ \App\Models\Outil::formatPrixToMonetaire($service->remise, false, false) }}</td>
                    </tr>
                    @endif
                    <tr class="sous-total">
                        <td class="g">Sous-total · {{ $service->type_paiement->designation ?? '' }}</td>
                        <td class="d">{{ \App\Models\Outil::formatPrixToMonetaire($service->net_calcule, false, false) }}</td>
                    </tr>
                </tbody>
            </table>
        </section>
        @endforeach

        <div style="margin-top: 15px; font-size: 20px">************************</div>
        <section style="margin-bottom: 20px; font-size: 20px;">
            <table>
                <tr>
                    <td class="g" style="font-size: 1em">Total</td>
                    <td class="d" style="font-size: 1em; padding: 10px 0">{{ \App\Models\Outil::formatPrixToMonetaire($total, false, true) }}</td>
                </tr>
            </table>
        </section>
        <footer><p style="font-size:10px">Votre Santé Notre Priorité</p></footer>
    </body>
</html>
