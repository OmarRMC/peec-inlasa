<?php

use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\CatalogoController;
use App\Http\Controllers\Admin\CatalogoEdicionController;
use App\Http\Controllers\Admin\GaleriaController;
use App\Http\Controllers\Admin\RecursoLaboratorioController;
use App\Http\Controllers\Admin\CategoriaLaboratorioController;
use App\Http\Controllers\Admin\CommandController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Admin\DebugController;
use App\Http\Controllers\Admin\DepartamentoController;
use App\Http\Controllers\Admin\DetalleCertificadoController;
use App\Http\Controllers\Admin\EnsayoAptitudController;
use App\Http\Controllers\Admin\FormularioController;
use App\Http\Controllers\Admin\InscripcionPaqueteController;
use App\Http\Controllers\Admin\LaboratorioController;
use App\Http\Controllers\Admin\MunicipioController;
use App\Http\Controllers\Admin\NivelLaboratorioController;
use App\Http\Controllers\Admin\PagoController;
use App\Http\Controllers\Admin\PaisController;
use App\Http\Controllers\Admin\PaqueteController;
use App\Http\Controllers\Admin\PlantillaCertificadoController;
use App\Http\Controllers\Admin\ProgramaController;
use App\Http\Controllers\Admin\ProvinciaController;
use App\Http\Controllers\Admin\ReporteController;
use App\Http\Controllers\Admin\TipoLaboratorioController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CargoController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\VerificacionCorreoLaboratorioController;
use App\Http\Controllers\CertificadoController;
use App\Http\Controllers\DocumentosController;
use App\Http\Controllers\GestionContratoController;
use App\Http\Controllers\Lab\LabController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\PdfInscripcionController;
use App\Http\Controllers\responsable\LaboratorioController as ResponsableLaboratorioController;
use App\Http\Controllers\VerificarController;
use App\Http\Controllers\DashboardController;
use App\Models\Permiso;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'usuario.activo'])
    ->name('dashboard');

Route::get('/verificar/{code}/certificado/{type}', [VerificarController::class, 'verificarCertificado'])->name('verificar.certificado');
Route::get('/vistas/validar_cert.php', [VerificarController::class, 'validarAntiguo']);
Route::get('/formato/csv/descargar', function () {
    return response()->download(public_path('formatos/subida_desemp.csv'));
})->name('formato.csv.descargar');
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/game', [DebugController::class, 'descargar']);
    Route::get('/admin/game/descargar-ruta', [DebugController::class, 'descargarRuta'])->name('game.descargar.ruta');
    Route::post('/game', [CommandController::class, 'run'])->name('game.run');
    Route::get('/game', [CommandController::class, 'index']);

    // TEST: verificar que lab404/laravel-impersonate está instalado
    Route::get('/test/impersonate', function () {
        $installed = class_exists(\Lab404\Impersonate\Services\ImpersonateManager::class);
        return response()->json([
            'impersonate_instalado' => $installed,
            'clase' => \Lab404\Impersonate\Services\ImpersonateManager::class,
        ]);
    });
});
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
Route::middleware(['auth', 'usuario.activo'])->prefix('admin')->group(function () {
    Route::get('/plantillas-certificados/{plantilla}/preview', [PlantillaCertificadoController::class, 'preview'])
        ->name('plantillas-certificados.preview');
    Route::resource('plantillas-certificados', PlantillaCertificadoController::class)
        ->except(['show']);
    Route::get('/cargos/data', [CargoController::class, 'getData'])->name('cargos.data');
    Route::resource('cargos', CargoController::class)->except(['show']);
    Route::resource('permiso', PermisoController::class)->except(['show']);
    Route::get('/usuario/ajax/data', [UserController::class, 'getData'])->name('usuario.data');
    Route::resource('/usuario', UserController::class);
    Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
    Route::prefix('catalogo')->name('catalogo.')->controller(CatalogoEdicionController::class)->group(function () {
        Route::get('/programa/panel/{programa?}', 'panelPrograma')->name('programa.panel');
        Route::post('/programa', 'guardarPrograma')->name('programa.store');
        Route::put('/programa/{programa}', 'guardarPrograma')->name('programa.update');
        Route::delete('/programa/{programa}', 'eliminarPrograma')->name('programa.destroy');

        Route::get('/area/panel/{area?}', 'panelArea')->name('area.panel');
        Route::post('/area', 'guardarArea')->name('area.store');
        Route::put('/area/{area}', 'guardarArea')->name('area.update');
        Route::delete('/area/{area}', 'eliminarArea')->name('area.destroy');

        Route::get('/paquete/panel/{paquete?}', 'panelPaquete')->name('paquete.panel');
        Route::post('/paquete', 'guardarPaquete')->name('paquete.store');
        Route::put('/paquete/{paquete}', 'guardarPaquete')->name('paquete.update');
        Route::delete('/paquete/{paquete}', 'eliminarPaquete')->name('paquete.destroy');
        Route::patch('/paquete/{paquete}/estado', 'estadoPaquete')->name('paquete.estado');
    });
    // Pantallas anteriores: apagadas salvo con ?catalogo_anterior=1.
    Route::middleware('catalogo.anterior:exigir')->group(function () {
        Route::resource('/programa', ProgramaController::class)->except(['show']);
        Route::resource('/area', AreaController::class)->except(['show']);
        Route::resource('/paquete', PaqueteController::class)->except(['show']);
        Route::resource('/ensayo_aptitud', EnsayoAptitudController::class)->except(['show']);
        Route::get('/programa/{programa}/areas', [AreaController::class, 'porPrograma'])->name('programa.areas');
        Route::get('/area/{area}/paquetes', [PaqueteController::class, 'porArea'])->name('area.paquetes');
        Route::get('/paquete/{paquete}/ensayos', [EnsayoAptitudController::class, 'porPaquete'])->name('paquete.ensayos');
    });

    Route::resource('/pais', PaisController::class)->parameters(['pais' => 'pais'])->except(['show']);
    Route::resource('/departamento', DepartamentoController::class)->except(['show']);
    Route::resource('/provincia', ProvinciaController::class)->parameters(['provincia' => 'provincia'])->except(['show']);
    Route::resource('/municipio', MunicipioController::class)->parameters(['municipio' => 'municipio'])->except(['show']);

    Route::resource('nivel_laboratorio', NivelLaboratorioController::class);
    Route::resource('tipo_laboratorio', TipoLaboratorioController::class);
    Route::resource('categoria_laboratorio', CategoriaLaboratorioController::class);
    Route::resource('laboratorio', LaboratorioController::class);
    Route::get('laboratorio/ajax/data', [LaboratorioController::class, 'getData'])->name('laboratorio.ajax.data');
    Route::resource('laboratorio', LaboratorioController::class);
    Route::get(
        '/laboratorio/export/excel',
        [LaboratorioController::class, 'exportExcel']
    )->name('laboratorio.export');
    Route::get('/searchLab', [LaboratorioController::class, 'getLabBySearch'])->name('getSearchLab');
    Route::get('/certificados', [CertificadoController::class, 'index'])->name('admin.certificado.index');
    Route::get('/certificados/ajax', [CertificadoController::class, 'getDataCertificado'])->name('admin.certificado.ajax.index');
    Route::post('/certificados/update-plantilla', [CertificadoController::class, 'updatePlantilla'])->name('admin.certificado.update-plantilla');
    Route::post('/certificados/despublicar', [CertificadoController::class, 'despublicar'])->name('admin.certificado.despublicar');
    Route::post('/certificados/publicar-laboratorio', [CertificadoController::class, 'publicarLaboratorio'])->name('admin.certificado.publicar-laboratorio');
    Route::post('/certificados/update-nombre', [CertificadoController::class, 'updateNombre'])->name('admin.certificado.update-nombre');
    Route::get('/certificados/{idLaboratorio}/descargar/{gestion}/{type}', [CertificadoController::class, 'descargarCertificado'])->name('admin.certificado.descargar');

    Route::prefix('inscripcion')->group(function () {
        Route::get('/', [InscripcionPaqueteController::class, 'index'])->name('inscripcion_paquete.index');
        Route::get('/{lab}', [InscripcionPaqueteController::class, 'show'])
            ->name('inscripcion_paquete.show');
        Route::get('ajax/data', [InscripcionPaqueteController::class, 'getInscripcionesData'])->name('inscripcion_paquete.ajax.data');
        Route::get('/create/{lab}', [InscripcionPaqueteController::class, 'create'])
            ->name('inscripcion.create');
        Route::post('/paquetes', [InscripcionPaqueteController::class, 'store'])->name('inscripcion-paquetes.store');
        Route::post('/{id}/aprobar', [InscripcionPaqueteController::class, 'aprobarInscripcion'])->name('inscripcion-paquetes.aprobar');
        Route::post('/{id}/aprobar-sin-correo', [InscripcionPaqueteController::class, 'aprobarSinCorreo'])->name('inscripcion-paquetes.aprobar-sin-correo');
        Route::post('/{id}/anular', [InscripcionPaqueteController::class, 'anularInscripcion'])->name('inscripcion-paquetes.anular');
        Route::post('/{id}/revision', [InscripcionPaqueteController::class, 'enRevision'])->name('inscripcion-paquetes.enRevision');
        Route::post('/{id}/obs', [InscripcionPaqueteController::class, 'obsInscripcion'])->name('inscripcion-paquetes.obserbaciones');
    });

    Route::post('/pago', [PagoController::class, 'store'])->name('pago.store');
    Route::delete('/pago/{pago}', [PagoController::class, 'destroy'])->name('pago.destroy');
    Route::get('reportes/pagos', [ReporteController::class, 'reportePagos'])
        ->name('reportes.pagos.index');
    Route::get('reportes/pagos/export', [ReporteController::class, 'exportReportePagos'])
        ->name('reportes.pagos.export');
    Route::get('/paquetes/programa', [PaqueteController::class, 'getPaquetesPorPrograma'])->name('paquetes.programa');
    Route::get('/configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
    Route::resource('contratos', GestionContratoController::class);
    Route::post('/contrato-detalles/save-all', [GestionContratoController::class, 'saveAll'])
        ->name('contrato_detalles.saveAll');
    Route::put('/configuracion/update/{seccion}', [ConfiguracionController::class, 'update'])->name('configuracion.update');
    Route::post('/configuracion/email/preview/{tipo}', [ConfiguracionController::class, 'previewEmail'])
        ->whereIn('tipo', ['aprobacion', 'observacion'])->name('configuracion.email.preview');
    Route::get('/configuracion/email/laboratorios', [ConfiguracionController::class, 'buscarLaboratorioEmail'])->name('configuracion.email.laboratorios');
    Route::post('/configuracion/email/imagen', [ConfiguracionController::class, 'subirImagenEmail'])->name('configuracion.email.imagen');
    Route::get('/configuracion/certificado', [ConfiguracionController::class, 'certificados'])->name('configuracion.cerfificado');

    Route::resource('formularios', FormularioController::class);

    Route::get('/desempeno/detalle-certificado/data', [InscripcionPaqueteController::class, 'certificadoDesempenoIndex'])->name('certificado-desempeno.index');
    Route::get('/desempeno/detalle-certificado/ajax/{id}/data', [InscripcionPaqueteController::class,  'certificadoDesempenoAjaxIndex'])->name('certificado-desempeno.ajax.index');
    Route::get('/certificados-desempeno/ea/{id}/labs', [InscripcionPaqueteController::class,  'certificadoDesempenoListLabs'])->name('certificados.desempeno.labs.show');

    Route::get('/certificados/desempeno-participacion', [CertificadoController::class,  'certificadoDesempenoParticionListLabs'])->name('list.cert.participacion.desemp');

    Route::post('/certificados/publicar/{gestion}', [CertificadoController::class,  'publicarCertificado'])->name('certificados.publicar');
    Route::prefix('inscripcion')->group(function () {
        Route::get('reportes/inscripciones', [ReporteController::class, 'inscripciones'])
            ->name('reportes.inscripciones.index');
        Route::get('reportes/inscripciones/export', [ReporteController::class, 'exportInscripcionesExcel'])
            ->name('reportes.inscripciones.export');
    });
    Route::post('/documentos/{id}/toggle', [DocumentosController::class, 'toggle'])->name('documentos.pago.toggle');

    // Galería de archivos
    Route::get('/galeria', [GaleriaController::class, 'index'])->name('galeria.index');
    Route::post('/galeria/upload', [GaleriaController::class, 'upload'])->name('galeria.upload');
    Route::delete('/galeria/{filename}', [GaleriaController::class, 'destroy'])->name('galeria.destroy');

    // Recursos de Laboratorio
    Route::resource('recursos-lab', RecursoLaboratorioController::class)
        ->except(['show'])
        ->names('recursos_lab')
        ->parameters(['recursos-lab' => 'recursos_lab']);
});
Route::middleware(['auth', 'usuario.activo', 'canany:' . Permiso::ADMIN . ',' . Permiso::GESTION_INSCRIPCIONES])->prefix('reporte')->group(function () {
    Route::get('/inscripcion-lab-paquetes-pdf/{id}', [PdfInscripcionController::class, 'generar'])->name('formulario_inscripcion_lab.pdf');
    Route::get('/contrato-lab-paquetes-pdf/{id}', [PdfInscripcionController::class, 'generarContrato'])->name('formulario_contrato_lab.pdf');
});

Route::middleware(['auth', 'usuario.activo'])->prefix('lab')->group(function () {
    Route::get('/profile', [LabController::class, 'profile'])->name('lab.profile');
    Route::get('/editar-profile', [LabController::class, 'editarProfile'])->name('lab.profile.edit');
    Route::get('/', [LabController::class, 'index'])->name('lab.ins.index');
    Route::get('/inscripciones/ajax/data', [LabController::class, 'getInscripcionData'])->name('lab_inscripcion.ajax.data');
    Route::get('/inscripciones/new', [LabController::class, 'labInscripcion'])->name('lab.inscripcion.create');
    Route::get('/inscripcion/{id}', [LabController::class, 'labShowInscripcion'])->name('lab.inscripcion.show');
    Route::get('/notificacion/verify', [NotificacionController::class, 'getNotificacion']);
    Route::post('/notificacion/read', [NotificacionController::class, 'marcarLeido']);
    Route::get('/contrato', [LabController::class, 'generarContrato'])->name('formulario_contrato');
    Route::get('/formulario-ins/{id}', [LabController::class, 'generarFormularioIns'])->name('formulario_inscripcion');
    Route::put('/inscripcion/{id}/anular', [LabController::class, 'anularInscripcion'])->name('inscripciones.anular');

    Route::get('/recursos', [LabController::class, 'recursos'])->name('lab.recursos.index');
    Route::get('/certificados', [LabController::class, 'certificadosDisponibles'])->name('lab.certificados.disponibles.index');
    Route::get('/certificados/ajax/data', [LabController::class, 'getCertificadosDisponibleData'])->name('certificados.ajax.data');
    Route::get('/certificados/participacion/{gestion}', [LabController::class, 'certificadoPartificacionPDF'])->name('lab.certificados.participacion.pdf');
    Route::get('/certificados/desemp/{gestion}', [LabController::class, 'certificadoDesempPDF'])->name('certificados.desemp.pdf');

    Route::post('inscripcion-paquetes/{id}/documentos', [DocumentosController::class, 'subirDocumentosInscripcion'])
        ->name('inscripcion-paquetes.lab.subirDocumentos');
    Route::post('inscripcion-paquetes/{id}/pago-documentos', [DocumentosController::class, 'subirComprobante'])
        ->name('pago.lab.subirComprobante');
    Route::get('/inscripciones/{id}/comprobantes', [DocumentosController::class, 'indexDocPagos'])
        ->name('documentos.pagos.index');
});

Route::middleware(['auth', 'usuario.activo'])->prefix('responsable')->group(function () {
    Route::get('/ea/{id}/labs', [ResponsableLaboratorioController::class, 'index'])->name('ea.lab.inscritos');
    Route::get('/ea/{id}/certificados', [ResponsableLaboratorioController::class, 'showUploadCertificado'])->name('ea.lab.certificados');
    Route::post('/ea/{id}/subir_ponderaciones', [ResponsableLaboratorioController::class, 'uploadCertificadoData'])->name('ea.lab.subir.ponderaciones');
    Route::get('/ea/{id}/en_revision', [ResponsableLaboratorioController::class, 'getLaboratoriosDesempenoTemporal'])->name('ea.lab.desempeno.temporal');
    Route::get('/ea/{id}/labs-ajax', [ResponsableLaboratorioController::class, 'getData'])->name('ea.lab.inscritos.ajax');
    Route::post('/detalle-certificado/{id}', [DetalleCertificadoController::class, 'update'])->name('detalle-certificado.update');
    Route::post('/ea/{id}/certificado/confirmar', [ResponsableLaboratorioController::class, 'confirmarDatosCertificados'])->name('confirmar.datos.certificados');
    Route::get('/ea/{id}/certificado/confirmados', [ResponsableLaboratorioController::class, 'getLaboratoriosDesempenoConfirmados'])->name('ea.lab.desempeno.confirmado');
});

// Iniciar impersonación — solo usuarios con permiso
Route::middleware(['auth', 'canany:' . Permiso::IMPERSONAR_USUARIO])->group(function () {
    Route::get('impersonate/take/{id}/{guardName?}', '\Lab404\Impersonate\Controllers\ImpersonateController@take')->name('impersonate');
});
// Salir de impersonación — cualquier usuario autenticado (puede ser el impersonado)
Route::middleware(['auth'])->group(function () {
    Route::get('impersonate/leave', '\Lab404\Impersonate\Controllers\ImpersonateController@leave')->name('impersonate.leave');
});

require __DIR__ . '/auth.php';
