<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\CompanySettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavedFilterController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\TicketCommentController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketLinkController;
use App\Http\Controllers\TicketSurveyController;
use App\Http\Controllers\TicketTemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/', [AuthController::class, 'showLogin'])->name('portal');
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::get('/usuario/login', [AuthController::class, 'showLogin'])->name('user.login');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/panel', DashboardController::class)->name('dashboard');
    Route::get('/usuario/tickets/nuevo', [TicketController::class, 'create'])->name('user.tickets.create');
    Route::get('/usuario/tickets', [TicketController::class, 'userTickets'])->name('user.tickets.index');
    Route::get('/tecnico/calendario', [TechnicianController::class, 'calendar'])->name('technician.calendar');
    Route::post('/tecnico/calendario/tareas', [TechnicianController::class, 'storeTask'])->name('technician.tasks.store');
    Route::patch('/tecnico/calendario/tareas/{task}', [TechnicianController::class, 'updateTask'])->name('technician.tasks.update');
    Route::get('/tecnico/soluciones', [TechnicianController::class, 'solutions'])->name('technician.solutions');

    Route::resource('tickets', TicketController::class)->except(['destroy']);
    Route::post('/tickets/{ticket}/comentarios', [TicketCommentController::class, 'store'])->name('tickets.comments.store');
    Route::post('/tickets/{ticket}/encuesta', [TicketSurveyController::class, 'store'])->name('tickets.surveys.store');
    Route::post('/tickets/{ticket}/relaciones', [TicketLinkController::class, 'store'])->name('tickets.links.store');
    Route::delete('/tickets/relaciones/{ticketLink}', [TicketLinkController::class, 'destroy'])->name('tickets.links.destroy');
    Route::patch('/tickets/{ticket}/estado', [TicketController::class, 'updateStatus'])->name('tickets.status');
    Route::patch('/tickets/{ticket}/asignacion', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::patch('/tickets/{ticket}/aprobar', [TicketController::class, 'approve'])->name('tickets.approve');
    Route::patch('/tickets/{ticket}/rechazar', [TicketController::class, 'reject'])->name('tickets.reject');

    Route::get('/aprobaciones', ApprovalController::class)->name('approvals.index');
    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/tecnicos', [UserController::class, 'technicians'])->name('technicians.index');
    Route::get('/administradores', [UserController::class, 'administrators'])->name('administrators.index');
    Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
    Route::put('/usuarios/{usuario}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/usuarios/{usuario}', [UserController::class, 'update']);
    Route::delete('/usuarios/{usuario}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/reportes', ReportController::class)->name('reports.index');
    Route::get('/plantillas', [TicketTemplateController::class, 'index'])->name('templates.index');
    Route::patch('/plantillas/{template}', [TicketTemplateController::class, 'update'])->name('templates.update');
    Route::post('/plantillas/{template}/campos', [TicketTemplateController::class, 'storeField'])->name('templates.fields.store');
    Route::patch('/plantillas/campos/{field}', [TicketTemplateController::class, 'updateField'])->name('templates.fields.update');
    Route::delete('/plantillas/campos/{field}', [TicketTemplateController::class, 'destroyField'])->name('templates.fields.destroy');
    Route::post('/filtros', [SavedFilterController::class, 'store'])->name('saved-filters.store');
    Route::delete('/filtros/{savedFilter}', [SavedFilterController::class, 'destroy'])->name('saved-filters.destroy');
    Route::get('/configuracion', [CompanySettingsController::class, 'index'])->name('company.settings');
    Route::patch('/configuracion', [CompanySettingsController::class, 'update'])->name('company.settings.update');
    Route::get('/inventario', [EquipmentController::class, 'index'])->name('equipment.index');
    Route::post('/inventario', [EquipmentController::class, 'store'])->name('equipment.store');
    Route::post('/inventario/importar', [EquipmentController::class, 'import'])->name('equipment.import');
    Route::put('/inventario/{equipment}', [EquipmentController::class, 'update'])->name('equipment.update');
    Route::post('/inventario/{equipment}/reportar', [EquipmentController::class, 'report'])->name('equipment.report');
});
