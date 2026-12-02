<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
// Xác thực tên miền với Zalo (file zalo_verifier<MÃ>.html) – chỉ khi .env có ZALO_SITE_VERIFICATION
Route::get('/zalo_verifier{code}.html', 'Zalo\\ZaloWebhookController@siteVerification')->where('code', '[A-Za-z0-9_\\-]+');
Route::get('/{any}', 'ApplicationController')->where('any', '^(?!api).*$');
