<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\ServiceSubmissionController as AdminServiceSubmissionController;
use App\Http\Controllers\Admin\UmkmController as AdminUmkmController;
use App\Http\Controllers\Admin\VillageActivityController as AdminVillageActivityController;
use App\Http\Controllers\Admin\VillageKnowledgeController;
use App\Http\Controllers\Admin\VillageOfficialController;
use App\Http\Controllers\Admin\VillagePotentialController;
use App\Http\Controllers\Admin\VillageProfileController;
use App\Http\Controllers\Admin\VillageServiceController;
use App\Http\Controllers\PepeBotController;
use App\Http\Controllers\PublicActivityController;
use App\Http\Controllers\PublicNewsController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\PublicServiceController;
use App\Http\Controllers\PublicUmkmController;
use App\Http\Controllers\Resident\ServiceSubmissionController as ResidentServiceSubmissionController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/profil-desa', [PublicPortalController::class, 'villageProfile'])->name('profil-desa');

Route::get('/berita', [PublicNewsController::class, 'index'])->name('berita.index');
Route::get('/berita/{slug}', [PublicNewsController::class, 'show'])->name('berita.show');

Route::get('/kegiatan', [PublicActivityController::class, 'index'])->name('kegiatan.index');
Route::get('/kegiatan/{slug}', [PublicActivityController::class, 'show'])->name('kegiatan.show');

Route::get('/layanan', [PublicServiceController::class, 'index'])->name('layanan.index');
Route::get('/layanan/{slug}', [PublicServiceController::class, 'show'])->name('layanan.show');

Route::get('/umkm', [PublicUmkmController::class, 'index'])->name('umkm.index');
Route::get('/umkm/{slug}', [PublicUmkmController::class, 'show'])->name('umkm.show');

Route::inertia('/pepebot', 'public/pepebot')->name('pepebot.index');
Route::post('/pepebot/ask', [PepeBotController::class, 'ask'])
    ->middleware('throttle:pepebot')
    ->name('pepebot.ask');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function (Request $request): Response {
        $user = $request->user();

        if ($user instanceof User && $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('dashboard')->toResponse($request);
    })->name('dashboard');
});

Route::middleware(['submissions.enabled', 'auth', 'verified', 'role:warga'])
    ->prefix('pengajuan')
    ->name('resident.submissions.')
    ->group(function () {
        Route::get('/', [ResidentServiceSubmissionController::class, 'index'])->name('index');
        Route::get('/create/{service:slug}', [ResidentServiceSubmissionController::class, 'create'])->name('create');
        Route::post('/', [ResidentServiceSubmissionController::class, 'store'])->name('store');
        Route::get('/{submission}', [ResidentServiceSubmissionController::class, 'show'])
            ->whereNumber('submission')
            ->name('show');
        Route::post('/{submission}/resubmit', [ResidentServiceSubmissionController::class, 'resubmit'])
            ->whereNumber('submission')
            ->name('resubmit');
        Route::get('/{submission}/documents/{document}/download', [ResidentServiceSubmissionController::class, 'downloadDocument'])
            ->whereNumber('submission')
            ->whereNumber('document')
            ->name('documents.download');
    });

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/knowledge', [VillageKnowledgeController::class, 'index'])->name('knowledge.index');
        Route::get('/knowledge/create', [VillageKnowledgeController::class, 'create'])->name('knowledge.create');
        Route::post('/knowledge', [VillageKnowledgeController::class, 'store'])->name('knowledge.store');
        Route::get('/knowledge/{knowledge}/edit', [VillageKnowledgeController::class, 'edit'])->name('knowledge.edit');
        Route::put('/knowledge/{knowledge}', [VillageKnowledgeController::class, 'update'])->name('knowledge.update');
        Route::patch('/knowledge/{knowledge}/verify', [VillageKnowledgeController::class, 'verify'])->name('knowledge.verify');
        Route::patch('/knowledge/{knowledge}/unverify', [VillageKnowledgeController::class, 'unverify'])->name('knowledge.unverify');
        Route::patch('/knowledge/{knowledge}/toggle-active', [VillageKnowledgeController::class, 'toggleActive'])->name('knowledge.toggle-active');
        Route::delete('/knowledge/{knowledge}', [VillageKnowledgeController::class, 'destroy'])->name('knowledge.destroy');
        Route::post('/knowledge/{knowledge}/restore', [VillageKnowledgeController::class, 'restore'])
            ->withTrashed()
            ->name('knowledge.restore');

        Route::get('/portal-settings', [VillageProfileController::class, 'edit'])->name('portal-settings.edit');
        Route::put('/portal-settings', [VillageProfileController::class, 'update'])->name('portal-settings.update');
        Route::patch('/portal-settings/verify', [VillageProfileController::class, 'verify'])->name('portal-settings.verify');
        Route::patch('/portal-settings/unverify', [VillageProfileController::class, 'unverify'])->name('portal-settings.unverify');

        Route::post('/portal-settings/officials', [VillageOfficialController::class, 'store'])->name('portal-settings.officials.store');
        Route::put('/portal-settings/officials/{official}', [VillageOfficialController::class, 'update'])->name('portal-settings.officials.update');
        Route::patch('/portal-settings/officials/{official}/verify', [VillageOfficialController::class, 'verify'])->name('portal-settings.officials.verify');
        Route::patch('/portal-settings/officials/{official}/unverify', [VillageOfficialController::class, 'unverify'])->name('portal-settings.officials.unverify');
        Route::patch('/portal-settings/officials/{official}/toggle-active', [VillageOfficialController::class, 'toggleActive'])->name('portal-settings.officials.toggle-active');
        Route::delete('/portal-settings/officials/{official}', [VillageOfficialController::class, 'destroy'])->name('portal-settings.officials.destroy');
        Route::post('/portal-settings/officials/{official}/restore', [VillageOfficialController::class, 'restore'])
            ->withTrashed()
            ->name('portal-settings.officials.restore');

        Route::post('/portal-settings/potentials', [VillagePotentialController::class, 'store'])->name('portal-settings.potentials.store');
        Route::put('/portal-settings/potentials/{potential}', [VillagePotentialController::class, 'update'])->name('portal-settings.potentials.update');
        Route::patch('/portal-settings/potentials/{potential}/verify', [VillagePotentialController::class, 'verify'])->name('portal-settings.potentials.verify');
        Route::patch('/portal-settings/potentials/{potential}/unverify', [VillagePotentialController::class, 'unverify'])->name('portal-settings.potentials.unverify');
        Route::patch('/portal-settings/potentials/{potential}/toggle-active', [VillagePotentialController::class, 'toggleActive'])->name('portal-settings.potentials.toggle-active');
        Route::delete('/portal-settings/potentials/{potential}', [VillagePotentialController::class, 'destroy'])->name('portal-settings.potentials.destroy');
        Route::post('/portal-settings/potentials/{potential}/restore', [VillagePotentialController::class, 'restore'])
            ->withTrashed()
            ->name('portal-settings.potentials.restore');

        Route::get('/layanan', [VillageServiceController::class, 'index'])->name('services.index');
        Route::get('/layanan/create', [VillageServiceController::class, 'create'])->name('services.create');
        Route::post('/layanan', [VillageServiceController::class, 'store'])->name('services.store');
        Route::get('/layanan/{service}/edit', [VillageServiceController::class, 'edit'])->name('services.edit');
        Route::put('/layanan/{service}', [VillageServiceController::class, 'update'])->name('services.update');
        Route::patch('/layanan/{service}/verify', [VillageServiceController::class, 'verify'])->name('services.verify');
        Route::patch('/layanan/{service}/unverify', [VillageServiceController::class, 'unverify'])->name('services.unverify');
        Route::patch('/layanan/{service}/toggle-status', [VillageServiceController::class, 'toggleStatus'])->name('services.toggle-status');
        Route::delete('/layanan/{service}', [VillageServiceController::class, 'destroy'])->name('services.destroy');
        Route::post('/layanan/{service}/restore', [VillageServiceController::class, 'restore'])
            ->withTrashed()
            ->name('services.restore');

        Route::get('/berita', [AdminNewsController::class, 'index'])->name('news.index');
        Route::get('/berita/create', [AdminNewsController::class, 'create'])->name('news.create');
        Route::post('/berita', [AdminNewsController::class, 'store'])->name('news.store');
        Route::get('/berita/{news}/edit', [AdminNewsController::class, 'edit'])
            ->whereNumber('news')
            ->name('news.edit');
        Route::put('/berita/{news}', [AdminNewsController::class, 'update'])
            ->whereNumber('news')
            ->name('news.update');
        Route::delete('/berita/{news}', [AdminNewsController::class, 'destroy'])
            ->whereNumber('news')
            ->name('news.destroy');
        Route::post('/berita/{news}/restore', [AdminNewsController::class, 'restore'])
            ->withTrashed()
            ->whereNumber('news')
            ->name('news.restore');
        Route::delete('/berita/{news}/force', [AdminNewsController::class, 'forceDestroy'])
            ->withTrashed()
            ->whereNumber('news')
            ->name('news.force-destroy');

        Route::get('/kegiatan', [AdminVillageActivityController::class, 'index'])->name('activities.index');
        Route::get('/kegiatan/create', [AdminVillageActivityController::class, 'create'])->name('activities.create');
        Route::post('/kegiatan', [AdminVillageActivityController::class, 'store'])->name('activities.store');
        Route::get('/kegiatan/{activity}/edit', [AdminVillageActivityController::class, 'edit'])
            ->whereNumber('activity')
            ->name('activities.edit');
        Route::put('/kegiatan/{activity}', [AdminVillageActivityController::class, 'update'])
            ->whereNumber('activity')
            ->name('activities.update');
        Route::delete('/kegiatan/{activity}', [AdminVillageActivityController::class, 'destroy'])
            ->whereNumber('activity')
            ->name('activities.destroy');
        Route::post('/kegiatan/{activity}/restore', [AdminVillageActivityController::class, 'restore'])
            ->withTrashed()
            ->whereNumber('activity')
            ->name('activities.restore');
        Route::delete('/kegiatan/{activity}/force', [AdminVillageActivityController::class, 'forceDestroy'])
            ->withTrashed()
            ->whereNumber('activity')
            ->name('activities.force-destroy');

        Route::get('/umkm', [AdminUmkmController::class, 'index'])->name('umkm.index');
        Route::get('/umkm/create', [AdminUmkmController::class, 'create'])->name('umkm.create');
        Route::post('/umkm', [AdminUmkmController::class, 'store'])->name('umkm.store');
        Route::get('/umkm/{umkm}', [AdminUmkmController::class, 'show'])
            ->whereNumber('umkm')
            ->name('umkm.show');
        Route::get('/umkm/{umkm}/edit', [AdminUmkmController::class, 'edit'])
            ->whereNumber('umkm')
            ->name('umkm.edit');
        Route::put('/umkm/{umkm}', [AdminUmkmController::class, 'update'])
            ->whereNumber('umkm')
            ->name('umkm.update');
        Route::patch('/umkm/{umkm}/verify', [AdminUmkmController::class, 'verify'])
            ->whereNumber('umkm')
            ->name('umkm.verify');
        Route::patch('/umkm/{umkm}/unverify', [AdminUmkmController::class, 'unverify'])
            ->whereNumber('umkm')
            ->name('umkm.unverify');
        Route::patch('/umkm/{umkm}/status', [AdminUmkmController::class, 'updateStatus'])
            ->whereNumber('umkm')
            ->name('umkm.update-status');
        Route::patch('/umkm/{umkm}/toggle-active', [AdminUmkmController::class, 'toggleActive'])
            ->whereNumber('umkm')
            ->name('umkm.toggle-active');
        Route::delete('/umkm/{umkm}', [AdminUmkmController::class, 'destroy'])
            ->whereNumber('umkm')
            ->name('umkm.destroy');
        Route::post('/umkm/{umkm}/restore', [AdminUmkmController::class, 'restore'])
            ->withTrashed()
            ->whereNumber('umkm')
            ->name('umkm.restore');

        Route::middleware('submissions.enabled')->group(function () {
            Route::get('/pengajuan', [AdminServiceSubmissionController::class, 'index'])->name('submissions.index');
            Route::get('/pengajuan/{submission}', [AdminServiceSubmissionController::class, 'show'])
                ->whereNumber('submission')
                ->name('submissions.show');
            Route::post('/pengajuan/{submission}/start-review', [AdminServiceSubmissionController::class, 'startReview'])
                ->whereNumber('submission')
                ->name('submissions.start-review');
            Route::patch('/pengajuan/{submission}/documents/{document}/verify', [AdminServiceSubmissionController::class, 'verifyDocument'])
                ->whereNumber(['submission', 'document'])
                ->name('submissions.verify-document');
            Route::post('/pengajuan/{submission}/decide', [AdminServiceSubmissionController::class, 'decide'])
                ->whereNumber('submission')
                ->name('submissions.decide');
            Route::patch('/pengajuan/{submission}/notes', [AdminServiceSubmissionController::class, 'updateNotes'])
                ->whereNumber('submission')
                ->name('submissions.update-notes');
            Route::get('/pengajuan/{submission}/documents/{document}/download', [AdminServiceSubmissionController::class, 'downloadDocument'])
                ->whereNumber(['submission', 'document'])
                ->name('submissions.documents.download');
            Route::delete('/pengajuan/{submission}', [AdminServiceSubmissionController::class, 'destroy'])
                ->whereNumber('submission')
                ->name('submissions.destroy');
            Route::post('/pengajuan/{submission}/restore', [AdminServiceSubmissionController::class, 'restore'])
                ->withTrashed()
                ->whereNumber('submission')
                ->name('submissions.restore');
        });
    });

require __DIR__.'/settings.php';
