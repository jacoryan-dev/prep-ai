<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\SimulationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(auth()->check() ? 'dashboard' : 'login'))->name('home');
Route::get('/dashboard', fn (Request $request) => to_route($request->user()->role === 'admin' ? 'admin.index' : 'candidate.dashboard'))
    ->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'role:candidate'])->controller(SimulationController::class)->group(function () {
    Route::get('/inicio', 'dashboard')->name('candidate.dashboard');
    Route::get('/historico', 'history')->name('history');
    Route::get('/simulados/novo', 'create')->name('simulation.create');
    Route::get('/simulados/disponibilidade', 'available')->name('simulation.available');
    Route::post('/simulados', 'store')->name('simulation.store');
    Route::prefix('/simulados/{simulation}')->name('simulation.')->group(function () {
        Route::get('/', 'summary')->name('summary');
        Route::get('/pdf', 'pdf')->name('pdf');
        Route::post('/iniciar', 'start')->name('start');
        Route::get('/prova', 'take')->name('take');
        Route::put('/resposta', 'answer')->name('answer');
        Route::post('/entregar', 'submit')->name('submit');
        Route::get('/resultado', 'result')->name('result');
        Route::get('/revisao', 'review')->name('review');
    });
});

Route::middleware(['auth', 'role:admin'])->prefix('/admin')->name('admin.')->controller(CatalogController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/concursos/novo', 'competition')->name('competition.new');
    Route::get('/concursos/{competition}/editar', 'competition')->name('competition.edit');
    Route::post('/concursos', 'saveCompetition');
    Route::put('/concursos/{competition}', 'saveCompetition');
    Route::post('/materias', 'saveSubject');
    Route::get('/concursos/{competition}/editais/novo', 'newNotice')->name('notice.new');
    Route::get('/editais/{notice}', 'showNotice')->name('notice.show');
    Route::get('/editais/{notice}/editar', 'editNotice')->name('notice.edit');
    Route::post('/concursos/{competition}/editais', 'saveNotice');
    Route::put('/editais/{notice}', 'updateNotice');
    Route::get('/editais/{notice}/provas/nova', 'newPaper')->name('paper.new');
    Route::get('/provas/{paper}', 'showPaper')->name('paper.show');
    Route::get('/provas/{paper}/editar', 'editPaper')->name('paper.edit');
    Route::post('/editais/{notice}/provas', 'savePaper');
    Route::put('/provas/{paper}', 'updatePaper');
    Route::delete('/provas/{paper}', 'destroyPaper');
    Route::get('/provas/{paper}/questoes/nova', 'newQuestion')->name('question.new');
    Route::get('/questoes/{question}/editar', 'editQuestion')->name('question.edit');
    Route::post('/provas/{paper}/questoes', 'saveQuestion');
    Route::put('/questoes/{question}', 'updateQuestion');
});
