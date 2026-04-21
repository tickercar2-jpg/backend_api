<?php

use Illuminate\Support\Facades\Route;
use Laravel\WorkOS\Http\Middleware\ValidateSessionWithWorkOS;
use App\Http\Controllers\Auth\WorkOSController as AuthController;
use WorkOS\WorkOS;
use WorkOS\AuthKit;

Route::inertia('/', 'Welcome')->name('home');




WorkOS::setApiKey(config('services.workos.key'));
WorkOS::setClientId(config('services.workos.client_id'));

Route::get("/callback", function (Request $request) {
    $code = $request->input("code");
    $profileAndToken = $sso->getProfileAndToken($code);

    $profile = $profileAndToken->profile;

    // Use the Test Organization ID to get started. Replace it with
    // the user’s real organization ID when you finish the integration.
    $organization = "org_test_idp";

    // Validate that this profile belongs to the organization used for authentication
    if ($profile->organization_id != $organization) {
        return Response::json(
            [
                "message" => "Unauthorized",
            ],
            401
        );
    }

    // Use the information in `profile` for further business logic.

    return redirect("/");
});

Route::post('/logout', [AuthController::class, 'logout']);
Route::middleware([
    'auth',
    ValidateSessionWithWorkOS::class,
])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

