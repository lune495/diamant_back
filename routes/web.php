<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CaisseController;
use App\Http\Controllers\VenteController;
use App\Http\Controllers\AchatController;
use App\Http\Controllers\AuthController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });
Route::get('/vente/ticket-pdf-pharmacie/{id}', [CaisseController::class,'generatePDF3']);
Route::get('/check_actif/{id?}',[CaisseController::class,'check_actif_compte']);
Route::get('/vente/historique-pdf-module/{module_id}/{start?}/{end?}', [CaisseController::class,'generateHistorique']);
Route::get('/prestation_medecin_stats/{id}/{start?}/{end?}', [CaisseController::class, 'prestation_medecin_stats']);
Route::get('/vente/situation-caisse-par-date/{start}/{end}/{id?}', [CaisseController::class,'FiltreSituationParDate']);
Route::get('/test', [CaisseController::class,'Notif']);
Route::get('/getAllCaProduit/{from?}/{to?}', [VenteController::class,'generateCaProduits']);
Route::get('/vente/situation-generale-pdf', [CaisseController::class,'generatePDF2']);
Route::get('/vente/situation-filtre-pdf/{start}', [CaisseController::class,'SituationParFiltreDate']);
Route::get('/vente/generate-pdf/{id}', [VenteController::class,'generatePDF']);
Route::get('/vente/situation', [VenteController::class,'generatePDF2']);
Route::post('cinetpay_retour_paiement_pack_api', [AchatController::class, 'cinetpay_retour_paiement_pack_api']);
Route::get('/cinetpay_retour_paiement_pack_client/{transaction_id}', [AchatController::class, 'cinetpay_retour_paiement_pack_client'])->name('cinetpay_retour_paiement_pack_client');
Route::get('/vente/ticket-pdf-service/{id}', [CaisseController::class,'generatePDF']);
Route::get('/vente/ticket-pdf-groupe/{ids}', [CaisseController::class,'generateGroupedPDF']);
