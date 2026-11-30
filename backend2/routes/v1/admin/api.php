<?php

use App\Http\Controllers\Api\Admin\PlaceController;
use Illuminate\Support\Facades\Route;

/*
 * Django: SessionAuthentication + IsAdminUser.
 * 'web' بيفعّل الجلسة و CSRF لأن routes/api.php ما فيها جلسة.
 * TODO: قرر آلية الصلاحيات (جدول users ما فيه is_admin/is_staff حالياً)
 *       وغيّر هالمصفوفة أو أضف Gate/Policy.
 */
$adminMiddleware = ['web', 'auth'];

Route::middleware($adminMiddleware)
    ->prefix('admin/places')
    ->controller(PlaceController::class)
    ->group(function () {
        Route::get('metadata', 'metadata');
        Route::get('geojson', 'map');

        Route::get('/', 'index');
        Route::post('/', 'store');

        Route::get('{place}', 'show')->whereNumber('place');
        Route::match(['put', 'patch'], '{place}', 'update')->whereNumber('place');
        Route::delete('{place}', 'destroy')->whereNumber('place');
    });
