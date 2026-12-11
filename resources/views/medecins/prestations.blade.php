<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prestations du médecin</title>
    <style>
        :root{
            --bg:#0b1220;
            --card:#121b2f;
            --card2:#0f172a;
            --text:#e5e7eb;
            --muted:#9ca3af;
            --line:rgba(255,255,255,.08);
            --good:#22c55e;
            --warn:#f59e0b;
            --bad:#ef4444;
            --accent:#60a5fa;
        }
        *{box-sizing:border-box}
        body{
            margin:0;
            background:linear-gradient(180deg, #060a12 0%, var(--bg) 40%, #060a12 100%);
            color:var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, "Noto Sans", "Apple Color Emoji","Segoe UI Emoji";
        }
        .container{
            max-width:1100px;
            margin:28px auto;
            padding:0 16px 40px;
        }
        .topbar{
            display:flex;
            gap:12px;
            align-items:flex-start;
            justify-content:space-between;
            margin-bottom:18px;
        }
        .title{
            margin:0;
            font-size:22px;
            font-weight:800;
            letter-spacing:.2px;
        }
        .subtitle{
            margin-top:6px;
            color:var(--muted);
            font-size:13px;
            line-height:1.5;
        }
        .pill{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:8px 12px;
            border:1px solid var(--line);
            border-radius:999px;
            background:rgba(255,255,255,.04);
            color:var(--muted);
            font-size:12px;
            white-space:nowrap;
        }
        .grid{
            display:grid;
            grid-template-columns: 1fr;
            gap:14px;
        }
        .card{
            background:linear-gradient(180deg, rgba(255,255,255,.04) 0%, rgba(255,255,255,.02) 100%), var(--card);
            border:1px solid var(--line);
            border-radius:16px;
            padding:14px;
            box-shadow: 0 10px 24px rgba(0,0,0,.25);
        }
        .cardHeader{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:12px;
            margin-bottom:10px;
        }
        .cardTitle{
            margin:0;
            font-weight:800;
            font-size:15px;
        }
        .meta{
            color:var(--muted);
            font-size:12px;
            margin-top:6px;
            display:flex;
            flex-wrap:wrap;
            gap:10px;
        }
        .badge{
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:4px 10px;
            border-radius:999px;
            border:1px solid var(--line);
            font-size:12px;
            color:var(--muted);
            background:rgba(255,255,255,.03);
        }
        .badge.good{ color:#bbf7d0; border-color:rgba(34,197,94,.35); background:rgba(34,197,94,.10);}
        .badge.bad{ color:#fecaca; border-color:rgba(239,68,68,.35); background:rgba(239,68,68,.10);}

        table{
            width:100%;
            border-collapse:separate;
            border-spacing:0;
            overflow:hidden;
            border-radius:12px;
            border:1px solid var(--line);
            background:rgba(0,0,0,.15);
        }
        thead th{
            text-align:left;
            font-size:12px;
            color:var(--muted);
            font-weight:700;
            padding:10px 12px;
            border-bottom:1px solid var(--line);
            background:rgba(255,255,255,.03);
        }
        tbody td{
            padding:10px 12px;
            border-bottom:1px solid var(--line);
            font-size:13px;
        }
        tbody tr:last-child td{ border-bottom:none; }
        .right{ text-align:right; }
        .totalsRow{
            display:grid;
            grid-template-columns: 1fr;
            gap:10px;
            margin-top:12px;
        }
        .totalsBox{
            background:rgba(255,255,255,.03);
            border:1px solid var(--line);
            border-radius:14px;
            padding:12px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:12px;
        }
        .totalsBox .label{
            color:var(--muted);
            font-size:12px;
        }
        .totalsBox .value{
            font-weight:900;
            font-size:14px;
        }
        .value.good{ color:#86efac; }
        .value.bad{ color:#fca5a5; }
        .value.warn{ color:#fcd34d; }

        .globalTotals{
            display:grid;
            grid-template-columns: repeat(3, 1fr);
            gap:12px;
            margin-top:16px;
        }
        .globalCard{
            border-radius:16px;
            border:1px solid var(--line);
            padding:14px;
            background:linear-gradient(180deg, rgba(96,165,250,.12) 0%, rgba(255,255,255,.02) 55%), var(--card2);
        }
        .globalCard .k{
            font-size:12px;
            color:var(--muted);
            margin-bottom:6px;
        }
        .globalCard .v{
            font-size:18px;
            font-weight:900;
        }

        .empty{
            padding:18px;
            border:1px dashed rgba(255,255,255,.18);
            border-radius:16px;
            background:rgba(255,255,255,.03);
            color:var(--muted);
            text-align:center;
        }

        @media (max-width: 900px){
            .globalTotals{ grid-template-columns: 1fr; }
            .pill{ display:none; }
        }
        a{ color:inherit; }
    </style>
</head>
<body>
    <div class="container">

        {{-- Gestion du cas ok=false --}}
        @if(isset($ok) && !$ok)
            <div class="card">
                <h1 class="title">Erreur</h1>
                <div class="subtitle">{{ $message ?? 'Une erreur est survenue.' }}</div>
            </div>
        @else

            <div class="topbar">
                <div>
                    <h1 class="title">Prestations du médecin</h1>
                    <div class="subtitle">
                        Médecin :
                        <strong>{{ $medecin->nom ?? '' }} {{ $medecin->prenom ?? '' }}</strong>
                        @if(!empty($medecin->module_nom))
                            — Module : <strong>{{ $medecin->module_nom }}</strong>
                        @endif
                        <br>
                        Période :
                        <strong>
                            {{ \Carbon\Carbon::parse($start)->format('d/m/Y H:i') }}
                        </strong>
                        →
                        <strong>
                            {{ \Carbon\Carbon::parse($end)->format('d/m/Y H:i') }}
                        </strong>
                        — Filtre : <strong>{{ ($onlyValid ?? true) ? 'Services validés uniquement' : 'Tous les services' }}</strong>
                    </div>
                </div>
                <div class="pill">
                    ID médecin : <strong style="color:var(--text)">{{ $medecin->id ?? '' }}</strong>
                </div>
            </div>

            {{-- Meta --}}
            <div class="meta" style="margin-bottom:14px;">
                <span class="badge">Nb services : {{ $meta['nb_services'] ?? 0 }}</span>
                <span class="badge">Nb prestations : {{ $meta['nb_lignes_prestations'] ?? 0 }}</span>
            </div>

            {{-- Totaux globaux --}}
            <div class="globalTotals">
                <div class="globalCard">
                    <div class="k">Total global avant remise</div>
                    <div class="v">{{ number_format($totaux['avant_remise'] ?? 0, 0, ',', ' ') }} FCFA</div>
                </div>
                <div class="globalCard">
                    <div class="k">Total global remises</div>
                    <div class="v" style="color:#fcd34d;">- {{ number_format($totaux['remises'] ?? 0, 0, ',', ' ') }} FCFA</div>
                </div>
                <div class="globalCard">
                    <div class="k">Total global après remise</div>
                    <div class="v" style="color:#86efac;">{{ number_format($totaux['apres_remise'] ?? 0, 0, ',', ' ') }} FCFA</div>
                </div>
            </div>

            <div style="height:14px"></div>

            @if(empty($services))
                <div class="empty">
                    Aucun service / prestation trouvé(e) pour ce médecin sur cette période.
                </div>
            @else
                <div class="grid">
                    @foreach($services as $s)
                        <div class="card">
                            <div class="cardHeader">
                                <div>
                                    <p class="cardTitle">
                                        Service #{{ $s['service_id'] }}
                                        @if(!empty($s['ref']))
                                            — Ref : {{ $s['ref'] }}
                                        @endif
                                    </p>
                                    <div class="meta">
                                        <span class="badge">
                                            Date : {{ \Carbon\Carbon::parse($s['date_service'])->format('d/m/Y H:i') }}
                                        </span>

                                        @if(!empty($s['module']['nom']))
                                            <span class="badge">Module service : {{ $s['module']['nom'] }}</span>
                                        @endif

                                        <span class="badge">Patient ID : {{ $s['patient_id'] }}</span>
                                        <span class="badge">User ID : {{ $s['user_id'] }}</span>

                                        @if($s['statut_valide'])
                                            <span class="badge good">Validé</span>
                                        @else
                                            <span class="badge bad">Non validé</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <table>
                                <thead>
                                    <tr>
                                        <th style="width:90px;">ID</th>
                                        <th>Prestation</th>
                                        <th class="right" style="width:160px;">Prix (prix_service)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($s['prestations'] as $p)
                                        <tr>
                                            <td>{{ $p['type_service_id'] }}</td>
                                            <td>{{ $p['nom'] }}</td>
                                            <td class="right">{{ number_format($p['prix'], 0, ',', ' ') }} FCFA</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <div class="totalsRow">
                                <div class="totalsBox">
                                    <div class="label">Total service avant remise</div>
                                    <div class="value">{{ number_format($s['total_avant_remise'], 0, ',', ' ') }} FCFA</div>
                                </div>

                                <div class="totalsBox">
                                    <div class="label">Remise (montant fixe)</div>
                                    <div class="value warn">
                                        - {{ number_format(($s['remise_effective'] ?? min($s['remise'], $s['total_avant_remise'])), 0, ',', ' ') }} FCFA
                                    </div>
                                </div>

                                <div class="totalsBox">
                                    <div class="label">Total service après remise</div>
                                    <div class="value good">{{ number_format($s['total_apres_remise'], 0, ',', ' ') }} FCFA</div>
                                </div>
                            </div>

                        </div>
                    @endforeach
                </div>
            @endif

        @endif
    </div>
</body>
</html>