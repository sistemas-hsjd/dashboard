<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\auth\AuthController;
use App\Http\Controllers\GeneralController;
use App\Http\Controllers\MailController;
use Illuminate\Support\Facades\Auth;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Refresh the anonymous form session without discarding entered data.
Route::get('/session/csrf-token', function (\Illuminate\Http\Request $request) {
    return response()->json([
        'token' => $request->session()->token(),
        'authenticated' => Auth::check(),
    ])->header('Cache-Control', 'no-store, private');
})->name('session.csrf-token');

Route::middleware(['guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::get('/iniciar-sesion', fn () => redirect()->route('login'));
    Route::post('/iniciar-sesion', [AuthController::class, 'login'])->name('iniciarSesion');
    Route::get('/mail', [MailController::class, 'index']);
    Route::get('/get-jefatura', [DashboardController::class, 'getJefatura']);
    Route::get('/recuperar-contrasena', function () {
        return view('contrasena.recuperar_contrasena');
    })->name('recuperarContrasena'); 
  
});

Route::middleware(['auth'])->group(function () {
    Route::resource('jefaturas', \App\Http\Controllers\JefaturaController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/usuarios', [\App\Http\Controllers\PortalUserController::class, 'index'])->name('portalUsers.index');
    Route::post('/session/heartbeat', function (\Illuminate\Http\Request $request) {
        $request->session()->put('portal_last_activity_at', time());

        return response()->noContent()->header('Cache-Control', 'no-store');
    })->name('session.heartbeat');
    Route::post('/session/extend', fn () => response()->json(['extended' => true]))->name('session.extend');
    Route::get('/registro-accesos/realtime', [\App\Http\Controllers\LoginLocationController::class, 'realtimeConfig']);
    Route::get('/registro-accesos', [\App\Http\Controllers\LoginLocationController::class, 'index'])->name('loginLocations.index');
    Route::get('/registro-accesos/data', [\App\Http\Controllers\LoginLocationController::class, 'data'])->name('loginLocations.data');
    Route::get('/inicio', [DashboardController::class, 'showSistemas'])->name('misSistemas');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/cambiar-contrasena', function () {
        return view('contrasena.cambiar_contrasena');
    })->name('cambiarContrasena');
});

Route::prefix('api')->group(function () {
    // Route::get('/get-default', [DashboardController::class, 'getDefault']);
    Route::post('/abrir-access', [DashboardController::class, 'abrirMsaccess']);
    Route::post('/cambiar-contrasena', [AuthController::class, 'changePasswordSistemas']);
    Route::post('/enviar-codigo', [AuthController::class, 'recuperarContrasena']);
    Route::get('/leer-excel', [GeneralController::class, 'leerExcel']);
    Route::post('/desactivar-enlaces', [DashboardController::class, 'desactivarEnlaces']);
    Route::post('/desactivar-sistema', [DashboardController::class, 'desactivarSistema']);
    Route::post('/actualizar-cuenta', [DashboardController::class, 'actualizarCuenta']);
    Route::post('/get-permiso-pop-up', [DashboardController::class, 'getPermisoPopup']);


    Route::post('/actualizar-popup', [DashboardController::class, 'actualizarPopup']);

    Route::post('/get-info', [DashboardController::class, 'getInfo']);
    Route::get('/get-sistemas', [DashboardController::class, 'getSistemas']);

    Route::post('/solicitar-cuenta', [DashboardController::class, 'solicitarCuentas']);
    Route::post('/get-funcionarios', [DashboardController::class, 'getFuncionarios']);   
    
    Route::get('/get-enlaces', [DashboardController::class, 'getALLEnlaces']);   

    Route::get('/get-popups', [DashboardController::class, 'getPopups']);

    Route::post('/get-persona', [GeneralController::class, 'getPersona']);
    Route::post('/data-inicial', [GeneralController::class, 'getInfoInicial']);
    Route::post('/get-mis-sistemas', [DashboardController::class, 'getMisSistemas']); 
    Route::post('/get-tutor', [DashboardController::class, 'getTutor']);    
}); 

Route::get('{view}', ApplicationController::class)
->where('view', '^(?!api|login|iniciar-sesion|logout|inicio).*$');

Route::post('/data-auth', function() {
    $user = Auth::user();

    if ($user) {
        return response()->json([
            'authenticated' => true,
            'user' => Auth::user(),
            'jefatura' => Auth::user()->jefatura
        ]);
    } else {
        return response()->json([
            'authenticated' => false,
            'user' => null,
            'jefatura' => null
        ]);
    }
});

