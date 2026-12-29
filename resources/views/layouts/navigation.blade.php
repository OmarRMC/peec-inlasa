@php
use App\Models\Permiso;
use App\Models\Configuracion;
@endphp
<!-- Navigation -->
<nav class="flex-1 px-2 py-4 space-y-1 text-sm overflow-y-auto">
    @if (true || Gate::any([Permiso::ADMIN, Permiso::VER_ESCRITORIO, Permiso::LABORATORIO]))
    <a href="{{ route('dashboard') }}" class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50">
        <x-menu.icono nombre="home" class="w-5 h-5 text-indigo-500" />
        <span>Escritorio</span>
    </a>
    @endif

    @if (Gate::any([Permiso::LABORATORIO]))
    <div>
        <button @click="openMenu !== 102 ? openMenu = 102 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="laboratorios" class="w-5 h-5 text-indigo-500" />
            <span>Laboratorio</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 2 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 102" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('lab.profile') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded">
                <x-menu.icono nombre="id-card-alt" class="w-4 h-4 mr-1 text-indigo-500" /> Perfil de laboratorio
            </a>
            @if (Configuracion::esPeriodoInscripcion())
            <a href="{{ route('lab.profile.edit') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded">
                <x-menu.icono nombre="user-edit" class="w-4 h-4 mr-1 text-indigo-500" /> Actualizar tu información
            </a>
            @endif
        </div>
    </div>
    @endif

    @if (Gate::any([Permiso::LABORATORIO]))
    <div>
        <button @click="openMenu !== 103 ? openMenu = 103 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="clipboard-list" class="w-5 h-5 text-indigo-500" />
            <span>Gestion de inscripciones</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 2 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 103" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('lab.ins.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded">
                <x-menu.icono nombre="listado" class="w-4 h-4 mr-1 text-indigo-500" />
                Listado de inscripciones
            </a>
            {{-- href="{{ route('formulario_contrato_lab.pdf') }}" --}}
            @if (Auth::user()->laboratorio->tieneIscripcionGestionActual())
            <a href="{{ route('formulario_contrato') }}" target="_blank"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded">
                <x-menu.icono nombre="file-signature" class="w-4 h-4 mr-1 text-indigo-500" /> Contrato
            </a>
            @endif
        </div>
    </div>
    @endif
    @if (Gate::any([Permiso::RESPONSABLE]))
    @php
    $user = Auth::user()->load(['responsablesEA', 'responsablesEA.paquete']);
    $ensayoAps = $user->responsablesEA;
    @endphp
    <div>
        <button @click="openMenu !== 20 ? openMenu = 20 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="vials" class="w-5 h-5 text-indigo-500" />
            <span>Gestión de Ensayos de Aptitud</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 20 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 20" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            @foreach ($ensayoAps as $ea)
            @php
            $paquete = $ea->paquete;
            $eaDesc = mb_strtolower(
            trim(\Normalizer::normalize($ea->descripcion, Normalizer::FORM_C)),
            'UTF-8',
            );
            $paqueteDesc = mb_strtolower(
            trim(\Normalizer::normalize($paquete->descripcion, Normalizer::FORM_C)),
            'UTF-8',
            );
            @endphp
            <div>
                <div class="font-semibold text-indigo-700 px-1 py-1">
                    {{-- <i class="fas fa-vial"></i> EA: {{ $ea->descripcion }} --}}
                    <a href="{{ route('ea.lab.inscritos', $ea->id) }}"
                        class="block px-1 py-1 text-[10px] text-gray-600 hover:bg-indigo-100 rounded">
                        <x-menu.icono nombre="flask" class="w-4 h-4 text-indigo-500" />
                        <p class="inline">
                            @if ($eaDesc == $paqueteDesc)
                            <span class="text-[12px]">
                                {{ $ea->descripcion }}
                            </span>
                            @else
                            {{ $paquete->descripcion }} <br>
                            <span class="text-[12px]">
                                {{ $ea->descripcion }}
                            </span>
                            @endif
                        </p>
                    </a>
                </div>
                {{-- @foreach ($ea->inscripciones as $inscripcion)
                            <a href="{{ route('ruta.lab.resultados', $inscripcion->laboratorio->id) }}"
                class="block px-5 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded">
                <i class="fas fa-flask w-4 mr-1 text-indigo-500"></i>
                {{ $inscripcion->laboratorio->nombre }}
                </a>
                @endforeach --}}
            </div>
            @endforeach
        </div>
        @if (Configuracion::estaHabilitadoCargarCertificado())
        <button @click="openMenu !== 21 ? openMenu = 21 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="clipboard-check" class="w-5 h-5 text-indigo-500" />
            <span>Registrar Evaluacion</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 20 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 21" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            @php
            $user = Auth::user()->load(['responsablesEA', 'responsablesEA.paquete']);
            $ensayoAps = $user->responsablesEA;
            @endphp
            @foreach ($ensayoAps as $ea)
            @php
            $paquete = $ea->paquete;
            $eaDesc = mb_strtolower(
            trim(\Normalizer::normalize($ea->descripcion, Normalizer::FORM_C)),
            'UTF-8',
            );
            $paqueteDesc = mb_strtolower(
            trim(\Normalizer::normalize($paquete->descripcion, Normalizer::FORM_C)),
            'UTF-8',
            );
            @endphp
            <div>
                <div class="font-semibold text-indigo-700 px-3 py-1">
                    {{-- <i class="fas fa-vial"></i> EA: {{ $ea->descripcion }} --}}
                    <a href="{{ route('ea.lab.certificados', $ea->id) }}"
                        class="block px-1 py-1 text-[10px] text-gray-600 hover:bg-indigo-100 rounded">
                        <x-menu.icono nombre="flask" class="w-4 h-4 mr-1 text-indigo-500" />
                        <p class="inline">
                            @if ($eaDesc == $paqueteDesc)
                            <span class="text-[12px]">
                                {{ $ea->descripcion }}
                            </span>
                            @else
                            {{ $paquete->descripcion }} <br>
                            <span class="text-[12px]">
                                {{ $ea->descripcion }}
                            </span>
                            @endif
                        </p>
                    </a>
                </div>
                {{-- @foreach ($ea->inscripciones as $inscripcion)
                            <a href="{{ route('ruta.lab.resultados', $inscripcion->laboratorio->id) }}"
                class="block px-5 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded">
                <i class="fas fa-flask w-4 mr-1 text-indigo-500"></i>
                {{ $inscripcion->laboratorio->nombre }}
                </a>
                @endforeach --}}
            </div>
            @endforeach
        </div>
        @endif
    </div>
    @endif


    <!-- Certificados -->
    @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_CERTIFICADOS]))
    <div>
        <button @click="openMenu !== 2 ? openMenu = 2 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="diploma" class="w-5 h-5 text-indigo-500" />
            <span>Certificados</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 2 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 2" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('plantillas-certificados.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="plantilla" class="w-4 h-4 text-indigo-400" /> Plantillas de certificados
            </a>
            <a href="{{ route('configuracion.cerfificado') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="ajustes-lab" class="w-4 h-4 text-indigo-400" /> Configuración
            </a>
            <a href="{{ route('list.cert.participacion.desemp') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="publicar" class="w-4 h-4 text-indigo-400" /> Publicar Certificados
            </a>
            <a href="{{ route('admin.certificado.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="award" class="w-4 h-4 text-indigo-400" /> Certificados
            </a>
        </div>
    </div>
    @endif
    @if (Gate::any([Permiso::ADMIN, Permiso::JEFE_PEEC]))
    <div>
        <button @click="openMenu !== 90 ? openMenu = 90 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="vials" class="w-5 h-5 text-indigo-500" />
            <span>Gestión de Ensayos de Aptitud</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 90 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 90" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('certificado-desempeno.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded">
                <x-menu.icono nombre="tasks" class="w-4 h-4 text-indigo-400" /> Administrar Ensayos
            </a>
        </div>
    </div>
    @endif
    @if (Gate::any([Permiso::LABORATORIO]))
    <div>
        <button @click="openMenu !== 300 ? openMenu = 300 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="diploma" class="w-5 h-5 text-indigo-500" />
            <span>Certificados</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 300 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 300" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('lab.certificados.disponibles.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded"><i
                    class="fas fa-medal"></i> Participación y Desempeño
            </a>
        </div>
    </div>
    @endif
    @if (Gate::any([Permiso::ADMIN, Permiso::CONFIGURACION]))
    <div>
        <button @click="openMenu !== 900 ? openMenu = 900 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="cogs" class="w-5 h-5 text-indigo-500" />
            <span>Configuracion general</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 900 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 900" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('configuracion.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="cogs" class="w-4 h-4 text-indigo-400" />
                <span>Configuración</span>
            </a>

            <a href="{{ route('contratos.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="file-signature" class="w-4 h-4 text-indigo-400" />
                <span>Configuración del contrato</span>
            </a>
            <a href="{{ route('formularios.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="boleta" class="w-4 h-4 text-indigo-400" />
                <span>Boleta de inscripción</span>
            </a>
        </div>
    </div>
    @endif
    @if (Gate::any([Permiso::LABORATORIO]))
    @php
        $recursosLabNav = \App\Models\RecursoLaboratorio::active()->exists();
    @endphp
    @if ($recursosLabNav)
    <!-- Recursos Laboratorio -->
    <a href="{{ route('lab.recursos.index') }}"
        class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50">
        <x-menu.icono nombre="folder-open" class="w-5 h-5 text-indigo-500" />
        <span>Recursos Lab.</span>
    </a>
    @endif
    @endif
    @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_INSCRIPCIONES, Permiso::GESTION_LABORATORIO]))
    <div>
        <button @click="openMenu !== 7 ? openMenu = 7 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="flask" class="w-5 h-5 text-indigo-500" />
            <span>Gestión de Laboratorio</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 7 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 7" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">

            @if (Gate::any([Permiso::ADMIN]))
            <a href="{{ route('nivel_laboratorio.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="nivel" class="w-4 h-4 text-indigo-400" /> Nivel de Laboratorio
            </a>
            @endif
            @if (Gate::any([Permiso::ADMIN]))
            <a href="{{ route('tipo_laboratorio.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="tipo" class="w-4 h-4 text-indigo-400" /> Tipo de Laboratorio
            </a>
            @endif
            @if (Gate::any([Permiso::ADMIN]))
            <a href="{{ route('categoria_laboratorio.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="tags" class="w-4 h-4 text-indigo-400" /> Categoría
            </a>
            @endif
            @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_LABORATORIO, Permiso::GESTION_INSCRIPCIONES]))
            <a href="{{ route('laboratorio.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="laboratorios" class="w-4 h-4 text-indigo-400" /> Laboratorios registrados
            </a>
            @endif
            @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_INSCRIPCIONES]))
            <a href="{{ route('inscripcion_paquete.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="clipboard-list" class="w-4 h-4 text-indigo-400" /> Inscripciones a paquetes
            </a>
            @endif
        </div>
    </div>
    @endif
    @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_PROGRAMAS_AREAS_PAQUETES_EA]))
    <a href="{{ route('catalogo.index') }}"
        class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 {{ request()->routeIs('catalogo.*') ? 'bg-indigo-100' : '' }}">
        <x-menu.icono nombre="catalogo" class="w-5 h-5 text-indigo-500" />
        <span>Catálogo</span>
    </a>
    @endif
    {{-- Menú anterior: solo si se encendió con ?catalogo_anterior=1 --}}
    @if (session(\App\Http\Middleware\CatalogoAnterior::SESION))
    @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_PROGRAMAS_AREAS_PAQUETES_EA]))
    <!--  Programas , Area , Paquetes y Ensayo Aptutud -->
    <div>
        <button @click="openMenu !== 4 ? openMenu = 4 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="boxes" class="w-5 h-5 text-indigo-500" />
            <span>Programas (anterior)</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 4 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 4" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">

            <a href="{{ route('programa.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="clipboard-list" class="w-4 h-4 text-indigo-400" /> <!-- icono para “Programas” -->
                Programas
            </a>

            <a href="{{ route('area.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="layer-group" class="w-4 h-4 text-indigo-400" /> <!-- icono para “Area” -->
                Área
            </a>

            <a href="{{ route('paquete.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="box-open" class="w-4 h-4 text-indigo-400" /> <!-- icono para “Paquetes” -->
                Paquetes
            </a>

            <a href="{{ route('ensayo_aptitud.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="vials" class="w-4 h-4 text-indigo-400" /> <!-- icono para “Ensayo de Aptitud” -->
                Ensayo de Aptitud
            </a>

        </div>

    </div>
    @endif
    @endif
    @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_GEOGRAFICA]))
    <!-- Ubicación Geográfica -->
    <div>
        <button @click="openMenu !== 6 ? openMenu = 6 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="globe-americas" class="w-5 h-5 text-indigo-500" />
            <span>Ubicación</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 6 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 6" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('pais.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="pais" class="w-4 h-4 text-indigo-400" /> País
            </a>
            <a href="{{ route('departamento.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="map" class="w-4 h-4 text-indigo-400" /> Departamento
            </a>
            <a href="{{ route('provincia.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="map-marked-alt" class="w-4 h-4 text-indigo-400" /> Provincia
            </a>
            <a href="{{ route('municipio.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="city" class="w-4 h-4 text-indigo-400" /> Municipio
            </a>
        </div>
    </div>
    @endif
    @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_USUARIO]))
    <!-- Usuarios y Roles -->
    <div>
        <button @click="openMenu !== 5 ? openMenu = 5 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="personas" class="w-5 h-5 text-indigo-500" />
            <span>Usuarios</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 5 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 5" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            <a href="{{ route('usuario.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="personas" class="w-4 h-4 text-indigo-400" /> Usuarios
            </a>
            <a href="{{ route('cargos.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="cargo" class="w-4 h-4 text-indigo-400" /> Cargos
            </a>
            <a href="{{ route('permiso.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="permiso" class="w-4 h-4 text-indigo-400" /> Permisos
            </a>
        </div>
    </div>
    @endif
    @if (false && Gate::any([Permiso::ADMIN]))
    {{-- <a href="#" class="flex items-center gap-3 px-3 py-2 rounded hover:bg-indigo-50">
                    <i class="fas fa-database w-5 text-indigo-500"></i>
                    <span>Datos Laboratorio</span>
                </a> --}}

    <a href="#" class="flex items-center gap-3 text-red-600 px-3 py-2 rounded hover:bg-red-50">
        <x-menu.icono nombre="book" class="w-5 h-5" />
        <span>Manual Usuario</span>
    </a>

    <a href="#" class="flex items-center gap-3 px-3 py-2 rounded hover:bg-indigo-50">
        <x-menu.icono nombre="info-circle" class="w-5 h-5 text-indigo-500" />
        <span>Acerca de</span>
    </a>
    @endif

    @if (Gate::any([Permiso::ADMIN]))
    <a href="{{ route('galeria.index') }}"
        class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50">
        <x-menu.icono nombre="images" class="w-5 h-5 text-indigo-500" />
        <span>Galería de archivos</span>
    </a>
    <a href="{{ route('recursos_lab.index') }}"
        class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50">
        <x-menu.icono nombre="folder-open" class="w-5 h-5 text-indigo-500" />
        <span>Recursos Lab.</span>
    </a>
    @endif

    @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_INSCRIPCIONES, Permiso::GESTION_LABORATORIO]))
    <div>
        <button @click="openMenu !== 500 ? openMenu = 500 : openMenu = null"
            class="w-full flex items-center gap-3 px-2 py-2 rounded hover:bg-indigo-50 text-left">
            <x-menu.icono nombre="chart-line" class="w-5 h-5 text-indigo-500" />
            <span>Reportes</span>
            <span class="ml-auto flex transition-transform duration-200" :class="openMenu === 500 && 'rotate-180'"><x-menu.icono nombre="chevron-down" class="w-4 h-4 text-gray-400" /></span>
        </button>
        <div x-show="openMenu === 500" x-collapse.duration.200ms class="ml-4 mt-1 space-y-1">
            @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_LABORATORIO, Permiso::GESTION_INSCRIPCIONES]))
            <a href="{{ route('reportes.inscripciones.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="clipboard-list" class="w-4 h-4 text-indigo-400" /> Reporte de inscripciones
            </a>
            @endif
            @if (Gate::any([Permiso::ADMIN, Permiso::GESTION_PAGOS, Permiso::GESTION_INSCRIPCIONES]))
            <a href="{{ route('reportes.pagos.index') }}"
                class="block px-3 py-1 text-sm text-gray-600 hover:bg-indigo-100 rounded flex items-center gap-2">
                <x-menu.icono nombre="pago" class="w-4 h-4 text-indigo-400" /> Reporte de pagos
            </a>
            @endif
        </div>
    </div>
    @endif

</nav>