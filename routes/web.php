<?php

use App\Http\Controllers\Api\ValidatePaymentPhoneController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContractController as AdminContractController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VehicleController as AdminVehicleController;
use App\Http\Controllers\Client\ContractController as ClientContractController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\ProfileController as ClientProfileController;
use App\Http\Controllers\Client\ReservationController;
use App\Http\Controllers\Client\ReviewController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\ContractVerifyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\Manager\ReservationController as ManagerReservationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/recherche', [HomeController::class, 'search'])->name('search');
Route::get('/vehicules/{vehicle:slug}', [HomeController::class, 'show'])->name('catalog.show');
Route::get('/contrats/verifier/{contract}', ContractVerifyController::class)->name('contracts.verify');

Route::post('/payment/callback', [PaymentController::class, 'callback'])
    ->middleware(['labpay.webhook', 'throttle:30,1'])
    ->name('payment.callback');

Route::middleware(['guest'])->group(function () {
    Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/two-factor', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
    Route::post('/two-factor/resend', [TwoFactorController::class, 'resend'])->name('two-factor.resend');
});

Route::middleware(['auth', 'verified', 'account.active'])->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->role->dashboardRoute());
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/2fa', [ProfileController::class, 'toggleTwoFactor'])->name('profile.2fa');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::post('/api/payment/validate-phone', ValidatePaymentPhoneController::class)
        ->middleware('throttle:60,1')
        ->name('payment.validate-phone');

    Route::prefix('admin')->middleware('role:admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('users', UserController::class);
        Route::patch('users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::resource('brands', BrandController::class)->except(['show']);
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('vehicles', AdminVehicleController::class);
        Route::delete('vehicles/{vehicle}/photos/{photo}', [AdminVehicleController::class, 'destroyPhoto'])->name('vehicles.photos.destroy');
        Route::resource('payments', AdminPaymentController::class);
        Route::patch('payments/{payment}/status', [AdminPaymentController::class, 'updateStatus'])->name('payments.status');
        Route::post('payments/{payment}/cancel', [AdminPaymentController::class, 'cancel'])->name('payments.cancel');
        Route::resource('contracts', AdminContractController::class);
        Route::get('logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::get('settings', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('settings.index');
        Route::patch('settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');
    });

    Route::prefix('gestionnaire')->middleware('role:manager,admin')->name('manager.')->group(function () {
        Route::get('/', [ManagerDashboardController::class, 'index'])->name('dashboard');
        Route::get('reservations', [ManagerReservationController::class, 'index'])->name('reservations.index');
        Route::get('reservations/{reservation}', [ManagerReservationController::class, 'show'])->name('reservations.show');
        Route::patch('reservations/{reservation}/status', [ManagerReservationController::class, 'updateStatus'])->name('reservations.status');
        Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('contracts', [AdminContractController::class, 'index'])->name('contracts.index');
        Route::get('vehicles', [AdminVehicleController::class, 'index'])->name('vehicles.index');
    });

    Route::prefix('client')->middleware('role:client,admin')->group(function () {
        Route::delete('vehicles/{vehicle}/photos/{photo}', [VehicleController::class, 'destroyPhoto'])->name('vehicles.photos.destroy');
        Route::resource('vehicles', VehicleController::class);
    });

    Route::prefix('client')->middleware('role:client,admin')->name('client.')->group(function () {
        Route::get('/', [ClientDashboardController::class, 'index'])->name('dashboard');
        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('vehicules/{vehicle}/reserver', [ReservationController::class, 'create'])->name('reservations.create');
        Route::post('vehicules/{vehicle}/reserver', [ReservationController::class, 'store'])->name('reservations.store');
        Route::get('reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
        Route::get('checkout/{reservation}', [PaymentController::class, 'checkout'])->name('checkout');
        Route::get('payment/{reservation}', [PaymentController::class, 'show'])->name('payment');
        Route::post('checkout/{reservation}/payer', [PaymentController::class, 'initiate'])->name('checkout.pay');
        Route::get('payment/{reservation}/statut', [PaymentController::class, 'reservationStatus'])->name('payment-status');
        Route::post('reservations/{reservation}/payer', [PaymentController::class, 'initiate'])->name('reservations.pay');
        Route::get('reservations/{reservation}/paiement', [PaymentController::class, 'show'])->name('reservations.payment');
        Route::get('reservations/{reservation}/paiement/statut', [PaymentController::class, 'reservationStatus'])->name('reservations.payment-status');
        Route::get('paiement/transactions/{transaction}/statut', [PaymentController::class, 'status'])->name('payment.status');
        Route::get('transactions', [PaymentController::class, 'history'])->name('transactions.index');
        Route::post('reservations/{reservation}/avis', [ReviewController::class, 'store'])->name('reviews.store');
        Route::get('contrats', [ClientContractController::class, 'index'])->name('contracts.index');
        Route::get('contrats/{contract}', [ClientContractController::class, 'show'])->name('contracts.show');
        Route::post('contrats/{contract}/signer', [ClientContractController::class, 'sign'])->name('contracts.sign');
        Route::get('contrats/{contract}/telecharger', [ClientContractController::class, 'download'])->name('contracts.download');
        Route::get('profil', [ClientProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profil', [ClientProfileController::class, 'update'])->name('profile.update');
        Route::patch('profil/2fa', [ClientProfileController::class, 'toggleTwoFactor'])->name('profile.2fa');
        Route::get('historique', [\App\Http\Controllers\Client\HistoryController::class, 'index'])->name('history.index');
    });

    Route::middleware(['auth', 'verified', 'account.active'])->prefix('pdf')->name('pdf.')->group(function () {
        Route::get('receipts/{payment}', [PdfController::class, 'receipt'])->name('receipt');
        Route::get('invoices/{reservation}', [PdfController::class, 'invoice'])->name('invoice');
        Route::get('contracts/{contract}', [PdfController::class, 'contract'])->name('contract');
        Route::get('reports/admin', [PdfController::class, 'report'])->name('report');
    });
});

require __DIR__.'/auth.php';
