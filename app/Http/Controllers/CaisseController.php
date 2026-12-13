<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Intervention\Image\Facades\Image as Image;
use App\Models\{Service,Outil,User,Patient,Produit,Module,ElementService,Log,TypeService,ClotureCaisse,Depense,Vente};
use \PDF;
use App\Events\MyEvent;
use \DNS1D;
use Illuminate\Support\Facades\Storage;

class CaisseController extends Controller
{
    private $queryName = "services";

    public function save(Request $request)
    {
        //dd($request->all());
        try 
        {
            $errors =null;
            $item = new Service();
            $patient = new Patient();
            $log = new Log();
            $user = Auth::user();
            if (!empty($request->id))
            {
                $item = Service::find($request->id);
            }
            if (empty($request->medecin_id))
            {
                $errors = "Renseignez le Medecin";
            }
            if (empty($request->nom))
            {
                $errors = "Renseignez le nom du patient";
            }

            if (empty($request->prenom))
            {
                $errors = "Renseignez le prénom du patient";
            }

            if (empty($request->date_naissance))
            {
                $errors = "Renseignez la date de naissance";
            }

            if (empty($request->telephone))
            {
                $errors = "Renseignez le telephone";
            }

            // Assurance : nom et taux de prise en charge (50, 60, … 100 %) vont ensemble
            $assurance_nom = trim((string) $request->assurance_nom);
            $taux_assurance = $request->taux_assurance !== null && $request->taux_assurance !== '' ? (int) $request->taux_assurance : null;
            if ($assurance_nom !== '' || $taux_assurance !== null)
            {
                if ($assurance_nom === '')
                {
                    $errors = "Renseignez le nom de l'assurance";
                }
                elseif (!in_array($taux_assurance, [50, 60, 70, 80, 90, 100], true))
                {
                    $errors = "Choisissez le taux de prise en charge de l'assurance (50 à 100 %)";
                }
            }

            // Au moins un acte est obligatoire (le bouton est deja bloque a l'ecran, on le verifie aussi ici)
            if (empty($request->type_services) || !is_array($request->type_services))
            {
                $errors = "Choisissez au moins un acte";
            }
            // La remise est un montant positif
            if ($request->remise !== null && $request->remise !== '' && (!is_numeric($request->remise) || (float) $request->remise < 0))
            {
                $errors = "La remise doit être un montant positif";
            }

             // Si des erreurs sont présentes, retour immédiat
            if (!empty($errors)) {
                return response()->json([
                    'data' => null,
                    'errors' => $errors,
                ], 400); // 400 Bad Request
            }
            $str_json_type_service = json_encode($request->type_services);
            $type_service_tabs = json_decode($str_json_type_service, true);
            // Ajoutez un verrouillage de la table factice pour éviter les opérations concurrentes.
            // DB::table('service_locks')->lockForUpdate()->get();
            DB::beginTransaction();
            $patient->nom = $request->nom;
            $patient->prenom = $request->prenom;
            $patient->adresse = $request->adresse;
            $patient->telephone = $request->telephone;
            $patient->date_naissance = $request->date_naissance;
            $patient->save();
            $id_patient = $patient->id;
            $item->patient_id = $id_patient ;
            $item->montant = $request->montant;
            $item->remise = $request->remise;
            $item->type_paiement_id = $request->type_paiement_id;
            $item->medecin_id = $request->medecin_id;
            $item->module_id = $request->module_id;
            $item->user_id = $user->id;

            $montant = 0;
            if (!isset($errors)) 
            {
                $item->save();
                $id = $item->id;
                    foreach ($type_service_tabs as $type_service_tab) 
                    {

                        $tpc = TypeService::find($type_service_tab['type_service_id']);
                        if (!isset($tpc)) {
                        $errors = "Type  Service inexistant";
                        }

                        $element_service = new ElementService();
                        $element_service->service_id =  $id;
                        $element_service->type_service_id =  $type_service_tab['type_service_id'];
                        $element_service->save();

                        if($element_service->save())
                        {
                            $montant  += $element_service->type_service->prix;
                        }
                    }

                    if (!empty($errors)) {
                        DB::rollback();
                        return response()->json([
                            'data' => null,
                            'errors' => $errors,
                        ], 400);
                    }
                    // Répartition assurance / patient sur le montant des actes
                    $montant_brut = $montant;
                    $montant_assurance = 0;
                    if ($taux_assurance !== null)
                    {
                        $montant_assurance = (int) round($montant_brut * $taux_assurance / 100);
                    }
                    $montant = $montant_brut - $montant_assurance; // part du patient
                    if($request->type_paiement_id == 3)
                    {
                        $montant = $montant + ($montant * 0.01);
                    }
                    // Montants en francs entiers (colonnes entières en base)
                    $montant = (int) round($montant);
                    // La remise ne peut pas couvrir tout le montant a payer par le patient
                    $remise_demandee = (float) ($item->remise ?? 0);
                    if ($remise_demandee > 0 && $remise_demandee >= $montant)
                    {
                        DB::rollback();
                        return response()->json([
                            'data' => null,
                            'errors' => "La remise (" . number_format($remise_demandee, 0, ',', ' ') . " F) ne peut pas être égale ou supérieure au montant à payer (" . number_format($montant, 0, ',', ' ') . " F). Vérifiez que vous n'avez pas saisi le prix dans le champ Remise.",
                        ], 400);
                    }
                    $item->assurance_nom = $taux_assurance !== null ? $assurance_nom : null;
                    $item->taux_assurance = $taux_assurance;
                    $item->montant_brut = $montant_brut;
                    $item->montant_assurance = $montant_assurance;
                    $item->montant_patient = (int) round($montant - (float) $item->remise);
                    $item->save();
                    $log->designation = $item->module->nom;
                    $log->id_evnt = $id;
                    $log->date = $request->date_caisse_anterieur ? $request->date_caisse_anterieur : $item->created_at;
                    $log->prix = $montant;
                    $log->remise = $item->remise;
                    $log->montant = $item->montant;
                    $log->assurance_nom = $item->assurance_nom;
                    $log->taux_assurance = $item->taux_assurance;
                    $log->montant_assurance = $montant_assurance;
                    $log->user_id = $user->id;
                    $log->save();
                DB::commit();
                return  Outil::redirectgraphql($this->queryName, "id:{$id}", Outil::$queries[$this->queryName]);
            }
        } catch (\Throwable $e) {
            DB::rollback();
            return response()->json([
                'data' => null,
                'errors' => [$e->getMessage()],
            ], 500); // 500 Internal Server Error
        }
    }

    public function annuler_ticket($id)
    {
        $service = Service::find($id);
        $service->statut_valide = false;
        $service->save();
        if (!$service) {
            return response()->json(['message' => 'Service non trouvé'], 404);
        };
        $log = Log::where('id_evnt', $service->id)->where('designation', $service->module->nom)->first();
        if (!$log) {
            return response()->json(['message' => 'Log non trouvé'], 404);
        }
        $log->statut_valide = false;
        $log->save();
        return Outil::redirectgraphql("services", "id:{$id}", Outil::$queries["services"]);
    }
    public function closeCaisse(Request $request)
    {
        try {
            // Calculez le montant total de la caisse à la fermeture (par exemple, en ajoutant les montants des consultations non facturées)
            // $totalCaisse = $request->montant_total;
            $errors =null;
            $montant = 0;
            $allDatesNotNull = DB::table('cloture_caisses')->whereNull('date_fermeture')->doesntExist();
            $count = DB::table('cloture_caisses')->count();
            if ($count === 0) {
                $logs = DB::table('logs')
                    ->select('designation', DB::raw('SUM(prix) AS total_prix'))
                    // ->where(function ($query) {
                    //     $query->where('created_at', '>', function ($subQuery) {
                    //         $subQuery->select('date_fermeture')
                    //             ->from('cloture_caisses')
                    //             ->whereNotNull('date_fermeture')
                    //             ->orderByDesc('date_fermeture')
                    //             ->limit(1);
                    //     });
                    // })
                    ->where('created_at', '<=', now())
                    ->groupBy('designation')
                    ->orderBy('designation')
                    ->get();
            } else {
                $logs = DB::table('logs')
                    ->select('designation', DB::raw('SUM(prix) AS total_prix'))
                    ->where(function ($query) {
                        $query->where('created_at', '>=', function ($subQuery) {
                            $subQuery->select('date_fermeture')
                                ->from('cloture_caisses')
                                ->orderByDesc('date_fermeture')
                                ->limit(1);
                        });
                    })
                    ->where('created_at', '<=', now())
                    ->where('statut_valide', true)
                    ->groupBy('designation')
                    ->orderBy('designation')
                    ->get();
            }        
            foreach ($logs as $log){

                $montant = $montant + $log->total_prix;
            }
            if ($montant == 0)
            {
                $errors = "Vous pouvez pas cloturer une caisse Vide";
            }
            $user = Auth::user();   
            // Enregistrez les détails de la clôture de caisse
            if (isset($errors))
            {
                throw new \Exception('{"data": null, "errors": "'. $errors .'" }');
            }
            $caisseCloture = new ClotureCaisse();
            $caisseCloture->date_fermeture = now(); // Ou utilisez la date/heure appropriée
            $caisseCloture->montant_total = $montant;
            $caisseCloture->user_id = $user->id;
            $caisseCloture->save();

            return response()->json(['message' => 'Caisse fermée avec succès.']);
        } catch (\Throwable $e) {
            return $e->getMessage();
            // return response()->json(['error' => 'Une erreur est survenue lors de la clôture de la caisse.']);
        }
    }
    
    public function Notif()
    {
        // event(new MyEvent("Hello"));
        dd("test");
    }

    public function generatePDF($id)
    {
        $results = [];
        $service = Service::with(['user','patient','medecin','module','element_services.type_service'])->find($id);
        $results['nom_module'] = Module::find($service->module_id)->nom ?? '';
        if($service!=null)
        {
         $results['service'] = $service;
         $pdf = PDF::loadView("pdf.ticket-service", $results);
         $measure = array(0,0,225.772,650.197);
         return $pdf->setPaper($measure, 'orientation')->stream();
         //  return $pdf->stream();
        }
    }


    /**
     * Clé d'identité d'un patient pour le regroupement de tickets.
     * Chaque prestation crée sa propre fiche patient : on compare donc
     * prénom + nom (sans accents, casse ni espaces superflus).
     */
    private static function cleRegroupementPatient($patient)
    {
        if (!$patient) {
            return null;
        }
        $texte = trim(($patient->prenom ?? '') . ' ' . ($patient->nom ?? ''));
        $texte = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($texte));
        $texte = preg_replace('/\s+/', ' ', $texte);
        return $texte === '' ? null : $texte;
    }

    // Un seul ticket regroupant plusieurs prestations d'un même patient
    public function generateGroupedPDF($ids)
    {
        $liste = array_values(array_unique(array_filter(array_map('intval', explode(',', $ids)))));
        $refus = function ($message) {
            return response("<div style=\"font-family:sans-serif;padding:40px;text-align:center\"><h2>Ticket groupé impossible</h2><p>" . e($message) . "</p></div>", 422);
        };
        if (count($liste) < 2) {
            return $refus("Sélectionnez au moins deux tickets.");
        }
        $services = Service::with(['user', 'patient', 'medecin', 'module', 'type_paiement', 'element_services.type_service'])
            ->whereIn('id', $liste)->orderBy('id')->get();
        if ($services->count() !== count($liste)) {
            return $refus("Un des tickets sélectionnés est introuvable.");
        }
        if ($services->contains(fn ($s) => $s->statut_valide === false)) {
            return $refus("Un ticket annulé ne peut pas être regroupé.");
        }
        $cles = $services->map(fn ($s) => self::cleRegroupementPatient($s->patient))->unique();
        if ($cles->count() !== 1 || $cles->first() === null) {
            return $refus("Les tickets doivent tous appartenir au même patient.");
        }

        // Montants par ticket, avec le même calcul que le ticket simple
        $total = 0;
        foreach ($services as $service) {
            $brut = $service->element_services->sum(fn ($el) => $el->type_service->prix ?? 0);
            $service->brut_calcule = $brut;
            $service->net_calcule = $brut - (int) ($service->montant_assurance ?? 0) - (float) ($service->remise ?? 0);
            $total += $service->net_calcule;
        }
        $nbActes = $services->sum(fn ($s) => $s->element_services->count());
        $nbLignesSup = $services->sum(fn ($s) => (!empty($s->taux_assurance) ? 2 : 0) + (!empty($s->remise) ? 1 : 0));
        $hauteur = 520 + 70 * $services->count() + 26 * ($nbActes + $nbLignesSup);

        $pdf = PDF::loadView("pdf.ticket-groupe", [
            'services' => $services,
            'patient'  => $services->first()->patient,
            'total'    => $total,
        ]);
        return $pdf->setPaper([0, 0, 225.772, max(650.197, $hauteur)], 'orientation')->stream();
    }

    public function check_actif_compte($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur introuvable.'
            ], 404);
        }

        $user->actif = !$user->actif;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => $user->actif 
                ? 'Compte activé avec succès.' 
                : 'Compte désactivé avec succès.',
            'user' => $user,
        ], 200);
    }
    
    public function generatePDF3($id)
    {
        $results = [];
        $queryName = "ventes";
        $vente = Vente::find($id);
        if($vente!=null)
        {
        $results['vente'] = $vente;
        $pdf = PDF::loadView("pdf.ticket-pharmacie", $results);
        $measure = array(0,0,225.772,650.197);
        return $pdf->setPaper($measure, 'orientation')->stream();
        }else{
            return view('notfound');
        }
    }

    public function generateHistorique($module_id,$start=null,$end=null)
    {
        $results = [];
        $latestClosureDate = DB::table('cloture_caisses')
                ->select(DB::raw('MAX(date_fermeture) AS latest_date_fermeture'))
                ->whereNotNull('date_fermeture')
                ->first();
        $latestClosureDate = $latestClosureDate->latest_date_fermeture;
        // Si $start n'est pas fourni, utiliser $latestClosureDate
        if (is_null($start)) {
            $start = $latestClosureDate;
        }

        // Si $end n'est pas fourni, utiliser la date actuelle
        if (is_null($end)) {
            $end = now();
        }
        $data = Service::with(['user','medecin','patient','module','element_services.type_service'])
                          ->where('module_id',$module_id)->whereBetween('created_at', [$start, $end])->get();
        $results['nom_module'] = Module::find($module_id)->nom ?? '';
        $results['data'] = $data;
        $results['derniere_date_fermeture'] = $start;
        $results['current_date'] = $end;
        $pdf = PDF::loadView("pdf.historique-pdf",$results);
        return $pdf->stream();

    }

    public function statutPDFpharmacie($id)
    {
        $vente = Vente::find($id);
        if($vente!=null)
        {
            if($vente->paye != 1){
                $ventes = $vente->vente_produits()->get();
                foreach ($ventes as $key => $vt) {
                    $produit = Produit::find($vt->produit_id);
                    $produit->qte = isset($produit) ? $produit->qte - $vt->qte : $produit->qte;
                    $produit->save();
                }
                $vente->paye = 1;
                $vente->save();
                event(new MyEvent($vente));
            }
            $log = Log::where('id_evnt',$id)->where('designation','pharmacie')->first();
            if($log!=null)
            {
                $log->statut_pharma = false;
                $log->save();
            }
        }   
    }

    function prestation_medecin_stats(int $medecin_id, $start = null, $end = null, bool $onlyValid = true)
    {
        // determine date range
        if (is_null($start)) {
            $latest = DB::table('cloture_caisses')
                ->select(DB::raw('MAX(date_fermeture) AS latest'))
                ->whereNotNull('date_fermeture')
                ->first();

            $start = ($latest && $latest->latest) ? $latest->latest : "1900-01-01 00:00:00";
        }
        $end = $end ?? now();

        // 1) Infos médecin
        $medecin = DB::table('medecins as m')
            ->leftJoin('modules as mo', 'mo.id', '=', 'm.module_id')
            ->select([
                'm.id',
                'm.nom',
                'm.prenom',
                'm.module_id',
                'mo.nom as module_nom',
            ])
            ->where('m.id', $medecin_id)
            ->first();

        if (!$medecin) {
            return [
                'ok' => false,
                'message' => 'Médecin introuvable',
                'medecin' => null,
                'start' => $start,
                'end' => $end,
                'services' => [],
                'totaux' => ['avant_remise' => 0, 'remises' => 0, 'apres_remise' => 0],
            ];
        }

        // 2) Query principal : service x prestation (type_service)
        $q = DB::table('services as s')
            ->join('element_services as es', 'es.service_id', '=', 's.id')
            ->join('type_services as ts', 'ts.id', '=', 'es.type_service_id')
            ->leftJoin('modules as ms', 'ms.id', '=', 's.module_id') // module du service
            ->select([
                's.id as service_id',
                's.ref',
                's.created_at as date_service',
                's.updated_at',
                's.user_id',
                's.patient_id',
                's.statut_valide',
                's.remise',

                'ms.id as module_service_id',
                'ms.nom as module_service_nom',

                'ts.id as type_service_id',
                'ts.nom as type_service_nom',
                'ts.prix as prix',
                // 'ts.prix_service as prix',
                'ts.module_id as type_service_module_id',
            ])->where('s.medecin_id', $medecin_id)->whereBetween('s.created_at', [$start, $end]);

        if ($onlyValid) {
            $q->where('s.statut_valide', true);
        }

        $rows = $q->orderByDesc('s.created_at')->get();

        // 3) Structuration + calculs (remise = montant fixe, prix = ts.prix)
        $services = [];
        $totalGlobalAvantRemise = 0.0;
        $totalGlobalRemises = 0.0;
        $totalGlobalApresRemise = 0.0;

        foreach ($rows as $r) {
            $serviceId = (int) $r->service_id;

            if (!isset($services[$serviceId])) {
                $services[$serviceId] = [
                    'service_id' => $serviceId,
                    'ref' => $r->ref,
                    'date_service' => $r->date_service,
                    'updated_at' => $r->updated_at,
                    'user_id' => $r->user_id,
                    'patient_id' => $r->patient_id,
                    'statut_valide' => (bool) $r->statut_valide,
                    'remise' => (float) $r->remise,

                    'module' => [
                        'id' => $r->module_service_id,
                        'nom' => $r->module_service_nom,
                    ],

                    'prestations' => [],
                    'total_avant_remise' => 0.0,
                    'total_apres_remise' => 0.0,
                ];
            }

            $prix = (float) ($r->prix ?? 0);

            $services[$serviceId]['prestations'][] = [
                'type_service_id' => (int) $r->type_service_id,
                'nom' => $r->type_service_nom,
                'prix' => $prix,
                'module_id' => (int) $r->type_service_module_id,
            ];

            $services[$serviceId]['total_avant_remise'] += $prix;
        }

        foreach ($services as &$s) {
            $avant = (float) $s['total_avant_remise'];
            $remise = (float) $s['remise'];

            $remiseEffective = min($remise, $avant);     // évite remise > total
            $apres = max(0, $avant - $remiseEffective);  // évite négatif

            $s['remise_effective'] = $remiseEffective;
            $s['total_apres_remise'] = $apres;

            $totalGlobalAvantRemise += $avant;
            $totalGlobalRemises += $remiseEffective;
            $totalGlobalApresRemise += $apres;
        }
        unset($s);

        return view('medecins.prestations', [
            'ok' => true,
            'message' => 'OK',
            'medecin' => $medecin,
            'start' => $start,
            'end' => $end,
            'onlyValid' => $onlyValid,
            'services' => array_values($services),
            'totaux' => [
                'avant_remise' => $totalGlobalAvantRemise,
                'remises' => $totalGlobalRemises,
                'apres_remise' => $totalGlobalApresRemise,
            ],
            'meta' => [
                'nb_services' => count($services),
                'nb_lignes_prestations' => count($rows),
            ],
        ]);
    }

    public function generatePDF2()
    {
        // Calculez le montant total de la caisse à la fermeture (par exemple, en ajoutant les montants des consultations non facturées)
        // $totalCaisse = $request->montant_total;
        $errors =null;
        $montant = 0;
        $results = [];
        $count = DB::table('cloture_caisses')->count();
        if ($count === 0) {
            $data = DB::table('logs')
                ->select('designation',DB::raw('SUM(prix) AS total_prix'))
                ->where('created_at','>',"1900-09-08 19:16:39")
                ->where('created_at','<=',now())
                ->where('statut_pharma','=','false')
                ->groupBy('designation')
                ->orderBy('designation')
                ->get()
                ->toArray();
                $latestClosureDate = now()->format('Y-m-d H:i:s');
                // Depense
                $depenses = DB::table('depenses')
                ->orderBy('id', 'asc')
                ->where('created_at','>',"1900-09-08 19:16:39")
                ->where('created_at','<=',now())
                ->get();
                $results['data'] = $data;
                $results['depenses'] = $depenses;
                $results['derniere_date_fermeture'] = $latestClosureDate;
                $results['current_date'] = now()->format('Y-m-d H:i:s');
                // dd($results);
        } else {
            $data = DB::table('logs')
                ->select('designation', DB::raw('SUM(prix - remise) AS total_prix'),DB::raw('SUM(remise) AS total_remise'))
                ->where(function ($query) {
                    $query->where('created_at', '>=', function ($subQuery) {
                        $subQuery->select('date_fermeture')
                            ->from('cloture_caisses')
                            ->orderByDesc('date_fermeture')
                            ->limit(1);
                    });
                })
                ->where('date', '<=', now())
                ->where('designation','!=','pharmacie')
                ->where('statut_valide', true)
                ->groupBy('designation')
                ->orderBy('designation')
                ->get();

                $latestClosureDate = DB::table('cloture_caisses')
                ->select(DB::raw('MAX(date_fermeture) AS latest_date_fermeture'))
                ->whereNotNull('date_fermeture')
                ->first();
                //dd($latestClosureDate);

                // PHARMACIE
                $pharmacie = DB::table('ventes')
                ->select(DB::raw('SUM(montant) AS montant'))
                // ->where('paye',true)
                ->whereBetween('created_at', [$latestClosureDate ? $latestClosureDate->latest_date_fermeture : "0000-00-00 00:00:00", now()])
                ->get();
                $pharmacie = $pharmacie->first()->montant;
                // Depense
                $depenses = DB::table('depenses')
                ->orderBy('id', 'asc')
                ->whereBetween('created_at', [$latestClosureDate ? $latestClosureDate->latest_date_fermeture : "0000-00-00 00:00:00", now()])
                ->get();
                $results['data'] = $data;
                $results['pharmacie'] = $pharmacie;
                $results['depenses'] = $depenses;
                $results['derniere_date_fermeture'] = $latestClosureDate->latest_date_fermeture;
                $results['current_date'] = now()->format('Y-m-d H:i:s');
                //dd($results);

                // Sortir manuellement la situation
                // $data = DB::table('logs')
                // ->select('designation', DB::raw('SUM(prix) AS total_prix'))
                // // ->where(function ($query) {
                // //     $query->where('created_at', '>=', function ($subQuery) {
                // //         $subQuery->select('date_fermeture')
                // //             ->from('cloture_caisses')
                // //             ->orderByDesc('date_fermeture')
                // //             ->limit(1);
                // //     });
                // // })
                // // ->where('created_at', '<=', now())
                // ->whereBetween('created_at', ["2024-07-05 14:03:58", "2024-07-06 07:43:07"])
                // // ->where('statut_pharma','=',false)
                // ->where('designation', '!=', 'pharmacie')
                // ->groupBy('designation')
                // ->orderBy('designation')
                // ->get();

                // // $latestClosureDate = DB::table('cloture_caisses')
                // // // ->select(DB::raw('MAX(date_fermeture) AS latest_date_fermeture'))
                // // // ->whereNotNull('date_fermeture')
                // // // ->first();
                // // ->orderBy('id', 'asc')
                // // ->whereBetween('date_fermeture', ["2024-07-05 14:03:58", "2024-07-06 07:43:07"])
                // // ->get();

                // //     // PHARMACIE
                // $pharmacie = DB::table('ventes')
                // ->select(DB::raw('SUM(montant) AS montant'))
                // ->where('statut',false)
                // ->whereBetween('created_at', ["2024-07-05 14:03:58", "2024-07-06 07:43:07"])
                // ->get();
                // $pharmacie = $pharmacie->first()->montant;
                // //dd($latestClosureDate);
                // // Depense
                // $depenses = DB::table('depenses')
                // ->orderBy('id', 'asc')
                // ->whereBetween('created_at', ["2024-07-05 14:03:58", "2024-07-06 07:43:07"])
                // ->get();
                // $results['data'] = $data;
                // $results['pharmacie'] = $pharmacie;
                // $results['depenses'] = $depenses;
                // $results['derniere_date_fermeture'] = "2024-07-05 14:03:58";
                // $results['current_date'] = "2024-07-06 07:43:07";
         }
        //  dd($data);
        $pdf = PDF::loadView("pdf.situation-pdf",$results);
        return $pdf->stream();
    }
    public function FiltreSituationParDate($start,$end,$id)
    {
        // Sortir manuellement la situation
                $data = DB::table('logs')
                ->select('designation', DB::raw('SUM(prix) AS total_prix'), DB::raw('SUM(remise) AS total_remise'))
                // ->where(function ($query) {
                //     $query->where('created_at', '>=', function ($subQuery) {
                //         $subQuery->select('date_fermeture')
                //             ->from('cloture_caisses')
                //             ->orderByDesc('date_fermeture')
                //             ->limit(1);
                //     });
                // })
                // ->where('created_at', '<=', now())
                ->whereBetween('created_at', [$start, $end])
                // ->where('statut_pharma','=',false)
                ->where('designation', '!=', 'pharmacie')
                ->where('statut_valide', true)
                ->groupBy('designation')
                ->orderBy('designation')
                ->get();

                $caisse_impayé = DB::table('services')
                ->select('*')
                ->where('statut_valide', false)
                ->whereBetween('created_at', [$start, $end])
                ->get();
                // @if(isset($caisse_impayes))
                //     <div class="table-container" style="margin-top: 20px;">
                //         <div class="table-wrapper" style="width: 100%;">
                //             <h4>CAISSE IMPAYÉS</h4>

                //             <table class="custom-table">
                //                 <tr>
                //                     <th>Nom</th>
                //                     <th>Prénom</th>
                //                     <th>Montant</th>
                //                 </tr>

                //                 @foreach($caisse_impayes as $caisse_impaye)
                //                     <tr>
                //                         <td>
                //                             <center>{{ $caisse_impaye->patient->nom }}</center>
                //                         </td>
                //                         <td>
                //                             <center>{{ $caisse_impaye->patient->prenom }}</center>
                //                         </td>
                //                         <td>
                //                             <center>{{ \App\Models\Outil::formatPrixToMonetaire($caisse_impaye->montant, false, false) }}</center>
                //                         </td>
                //                     </tr>
                //                 @endforeach
                //             </table>
                //         </div>
                //     </div>
                // @endif
                // dd($caisse_impayé);
                // $latestClosureDate = DB::table('cloture_caisses')
                // // ->select(DB::raw('MAX(date_fermeture) AS latest_date_fermeture'))
                // // ->whereNotNull('date_fermeture')
                // // ->first();
                // ->orderBy('id', 'asc')
                // ->whereBetween('date_fermeture', ["2024-07-05 14:03:58", "2024-07-06 07:43:07"])
                // ->get();
                //     // PHARMACIE
                $pharmacie = DB::table('ventes')
                ->select(DB::raw('SUM(montant) AS montant'))
                ->where('statut',false)
                ->whereBetween('created_at', [$start, $end])
                ->get();
                $pharmacie = $pharmacie->first()->montant;
                //dd($latestClosureDate);
                // Depense
                $depenses = DB::table('depenses')
                ->orderBy('id', 'asc')
                ->whereBetween('created_at', [$start, $end])
                ->get();
                $results['data'] = $data;
                $results['pharmacie'] = $pharmacie;
                $results['depenses'] = $depenses;
                $results['derniere_date_fermeture'] = $start;
                $results['current_date'] = $end;
                $results['numero_caisse'] = $id;
                $results['caisse_impayes'] = $caisse_impayé;
            $pdf = PDF::loadView("pdf.situation-pdf",$results);
            return $pdf->stream();
    }
    public function SituationParFiltreDate($start)
    {
        // dd($start);
        $data = DB::table('cloture_caisses')
        ->select('*')
        ->where('created_at', '>=', function ($query) use ($start) {
            $query->selectRaw('MIN(created_at)')
                ->from('cloture_caisses')
                ->whereDate('created_at', '=', $start);
        })
        ->where('created_at', '<', function ($query) use ($start) {
            $query->selectRaw('MIN(created_at)')
                ->from('cloture_caisses')
                ->where('created_at', '>', "{$start}");
        })
        ->orderBy('created_at')
        ->get();
        dd($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }


    public function generatePDF6(Request $request)
    {
        $numBarcodes = $request->input('num_barcodes', 10); // Par défaut 10 codes-barres si non spécifié
        $barcodes = [];

        for ($i = 0; $i < 10; $i++) {
            // Générer un code-barres unique, par exemple un nombre aléatoire de 12 chiffres
            $barcode = str_pad(mt_rand(0, 999999999999), 12, '0', STR_PAD_LEFT);
            $barcodes[] = $barcode;
        }

        $barcodeImages = [];
        foreach ($barcodes as $barcode) {
            // Créer un chemin pour chaque image dans le sous-répertoire 'barcodes'
            $imagePath = 'barcodes/' . $barcode . '.png';
            $barcodeImage = DNS1D::getBarcodePNG($barcode, 'C39');

            // Stocker l'image
            Storage::disk('public')->put($imagePath, base64_decode($barcodeImage));

            // Ajouter le chemin complet de l'image dans le tableau
            $barcodeImages[] = [
                'code' => $barcode,
                'image' => public_path('storage/' . $imagePath),
            ];
        }

        // Générer le PDF
        $pdf = PDF::loadView('pdf.barcode_pdf', compact('barcodeImages'));
        return $pdf->stream();
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

     /**
     * Search for a name.
     * @param str $name
     */
    public function search($name)
    {
        //
        return Consultation::where('titre','like','%'.$name)->get();
    }
}