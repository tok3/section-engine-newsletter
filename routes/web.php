<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Tok3\SectionEngineAudience\Http\Controllers\AccessController;
use Tok3\SectionEngineAudience\Http\Controllers\ClaimConfirmationController;
use Tok3\SectionEngineAudience\Http\Controllers\ClaimRequestController;
use Tok3\SectionEngineAudience\Http\Controllers\ConfirmController;
use Tok3\SectionEngineAudience\Http\Controllers\ExternalEmbedController;
use Tok3\SectionEngineAudience\Http\Controllers\ExternalEmbedScriptController;
use Tok3\SectionEngineAudience\Http\Controllers\ListExportController;
use Tok3\SectionEngineAudience\Http\Controllers\OfferPageController;
use Tok3\SectionEngineAudience\Http\Controllers\OfferTestRunAccessController;
use Tok3\SectionEngineAudience\Http\Controllers\OfferTestRunConfirmationController;
use Tok3\SectionEngineAudience\Http\Controllers\ProofController;
use Tok3\SectionEngineAudience\Http\Controllers\SubscribeController;
use Tok3\SectionEngineAudience\Http\Controllers\UnsubscribeController;
use Tok3\SectionEngineAudience\Http\Middleware\ExternalEmbedCors;
use Tok3\SectionEngineAudience\Models\ExternalEmbed;

Route::middleware('web')
    ->prefix(trim((string) config('audience.offer_page_prefix', 'angebot'), '/'))
    ->name('section-engine-audience.offer-page.')
    ->group(function (): void {
        Route::get('{list}/{offer}', [OfferPageController::class, 'listed'])->name('listed');
        Route::get('{offer}', [OfferPageController::class, 'unlisted'])->name('unlisted');
    });

Route::middleware('web')->prefix(trim(config('audience.route_prefix', 'audience'), '/'))->name('section-engine-audience.')->group(function (): void {
    Route::get('embed.js', ExternalEmbedScriptController::class)->name('external.script');
    Route::get('embed/{embed}/form', [ExternalEmbedController::class, 'form'])
        ->middleware(ExternalEmbedCors::class)
        ->name('external.form');
    Route::options('embed/{embed}/subscribe', fn (ExternalEmbed $embed) => response()->noContent())
        ->middleware(ExternalEmbedCors::class)
        ->name('external.preflight');
    Route::post('embed/{embed}/subscribe', [ExternalEmbedController::class, 'subscribe'])
        ->middleware(ExternalEmbedCors::class)
        ->withoutMiddleware([
            VerifyCsrfToken::class,
            ValidateCsrfToken::class,
            PreventRequestForgery::class,
        ])->name('external.subscribe');
    Route::get('embed/{embed}', [ExternalEmbedController::class, 'show'])->name('external.show');
    Route::get('lists/{list}/export', ListExportController::class)->name('list-export');
    Route::get('access/{token}', AccessController::class)->name('access');
    Route::get('access/{token}/download', [AccessController::class, 'download'])->name('access.download');
    Route::get('test-run/{testRun}/{verifier}', [OfferTestRunConfirmationController::class, 'show'])->name('test-run.confirm.show');
    Route::post('test-run/{testRun}/{verifier}', [OfferTestRunConfirmationController::class, 'confirm'])->name('test-run.confirm');
    Route::get('test-access/{token}', [OfferTestRunAccessController::class, 'show'])->name('test-run.access');
    Route::get('test-access/{token}/download', [OfferTestRunAccessController::class, 'download'])->name('test-run.download');
    Route::post('claim/{offer}', ClaimRequestController::class)->name('claim.request');
    Route::get('claim-confirm/{claim}/{verifier}', [ClaimConfirmationController::class, 'show'])->name('claim.confirm.show');
    Route::post('claim-confirm/{claim}/{verifier}', [ClaimConfirmationController::class, 'confirm'])->name('claim.confirm');
    Route::get('proof/{contact}', ProofController::class)->name('proof');
    Route::get('unsubscribe/{subscription}', [UnsubscribeController::class, 'show'])->middleware('signed')->name('unsubscribe.show');
    Route::post('unsubscribe/{subscription}', [UnsubscribeController::class, 'unsubscribe'])->middleware('signed')->name('unsubscribe');
    Route::post('unsubscribe/{subscription}/one-click', [UnsubscribeController::class, 'oneClick'])
        ->middleware('signed')->withoutMiddleware([
            VerifyCsrfToken::class,
            ValidateCsrfToken::class,
            PreventRequestForgery::class,
        ])->name('unsubscribe.one-click');
    Route::get('confirm/{subscription}/{token}', [ConfirmController::class, 'show'])->name('confirm.show');
    Route::post('confirm/{subscription}/{token}', [ConfirmController::class, 'confirm'])->name('confirm');
    Route::post('subscribe', SubscribeController::class)->name('subscribe');
});
