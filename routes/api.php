<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/transactions')->group(function () {
    Route::post('/initier', [ApiController::class, 'initierTransaction']);
    Route::get('/{reference}/recapitulatif', [ApiController::class, 'getRecapitulatifTransaction']);
    Route::post('/{reference}/valider-paiement', [ApiController::class, 'validerPaiementTransaction']);
    Route::get('/{reference}/confirmation', [ApiController::class, 'getConfirmationTransaction']);
});
