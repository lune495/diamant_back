<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HistoireController;
use App\Http\Controllers\TypeServiceController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\DepenseController;
use App\Http\Controllers\CaisseController;
use App\Http\Controllers\MedecinController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\Labo2Controller;
use App\Http\Controllers\VenteController;
use App\Http\Controllers\FamilleController;
use App\Http\Controllers\MaterniteController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ApprovisionnementController;
use App\Http\Controllers\SuiviController;
use App\Http\Controllers\DossierController;
use App\Http\Controllers\AchatController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|


*/
// Route::get('/histoires',[HistoireController::class, 'index']);

Route::post('/register',[AuthController::class,'register']);
// Mode simulation : indique au front sur quelle base travaille le serveur
Route::get('/mode-simulation', function () {
    return response()->json([
        'simulation' => config('database.default') === \App\Http\Middleware\ModeSimulation::CONNEXION,
        'base'       => \Illuminate\Support\Facades\DB::connection()->getDatabaseName(),
    ]);
});
Route::post('/login',[AuthController::class,'login']);
Route::put('/users/{id}',[AuthController::class, 'update']);

Route::group(['middleware' => ['auth:sanctum']],function()
{
    Route::post('/produits/{id?}',[ProduitController::class,'save']);
    Route::post('/cinetpay_payer_pack', [AchatController::class, 'cinetpay_payer_pack']);
    Route::post('/caisse',[CaisseController::class,'save']);
    Route::post('/updatenotification',[SuiviController::class,'updatenotif']);
    Route::post('/changestatut/{id}',[CaisseController::class,'statutPDFpharmacie']);
    Route::post('/cloture_caisse',[CaisseController::class,'closeCaisse']);
    Route::post('/annuler_ticket/{id}',[CaisseController::class,'annuler_ticket']);
    Route::post('/clients',[ClientController::class,'save']);
    Route::delete('/ventes/{id}',[VenteController::class,'delete']);
    Route::post('/type_service',[TypeServiceController::class,'save']);
    Route::post('/module',[ModuleController::class,'save']);
    Route::post('/venteannulee/{id}',[VenteController::class,'abortsale']);
    Route::post('/fournisseurs',[FournisseurController::class,'save']);
    Route::post('/approannulee/{id}',[ApprovisionnementController::class,'abortappro']);
    Route::post('/dossier',[DossierController::class,'save']);
    Route::post('/approvisionnements',[ApprovisionnementController::class,'save']);
    Route::post('/suivi/{id?}',[SuiviController::class,'save']);
    Route::post('/medecin',[MedecinController::class,'save']);
    Route::post('/ventes',[VenteController::class,'save']);
    // Route::put('/users/{id}',[AuthController::class, 'update']);
    Route::put('/familles/{id}',[FamilleController::class,'update']);
    Route::delete('/familles/{id}',[FamilleController::class,'delete']);
    Route::post('/familles',[FamilleController::class,'save']);
    Route::post('/depense',[DepenseController::class,'save']);
    Route::post('/labo',[LaboController::class,'save']);
    Route::post('/labo2',[Labo2Controller::class,'save']);
    Route::post('/maternite', [MaterniteController::class,'save']);
});