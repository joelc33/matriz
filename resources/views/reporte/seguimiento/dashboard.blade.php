<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Monitoreo a la Carga de Matriz de Seguimiento - Ejercicio {{ $ejercicioInicial }}</title>
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
          },
          colors: {
            navy: {
              900: '#000000',
              800: '#15428B',
              700: '#1F2937',
            },
            ext: {
              bg: '#DFE8F6',
              light: '#EDF4FD',
              panel: '#DDECFE',
              header: '#C3DAF9',
              border: '#99BBE8',
              borderDark: '#8DB2E3',
              accent: '#A3C7F3',
            },
            royal: {
              600: '#2563EB',
              700: '#1D4ED8',
            }
          }
        }
      }
    }
  </script>
  <style>
    .ext-header-bg {
      background: linear-gradient(180deg, #E8F2FE 0%, #CEE2FC 52%, #B9D3F5 100%);
    }
    .ext-subbar-bg {
      background: linear-gradient(180deg, #F0F6FE 0%, #DCEBFC 100%);
    }
    .ext-btn {
      background: linear-gradient(180deg, #FFFFFF 0%, #E7F0FC 100%);
      border: 1px solid #8DB2E3;
      color: #000000;
    }
    .ext-btn:hover {
      background: linear-gradient(180deg, #F4F9FF 0%, #CFE2FA 100%);
      border-color: #6D95E0;
    }
    .ext-btn-primary {
      background: linear-gradient(180deg, #D3E6FC 0%, #9EC3F2 100%);
      border: 1px solid #6D95E0;
      color: #000000;
    }
    .ext-btn-primary:hover {
      background: linear-gradient(180deg, #C2DCFA 0%, #86B3EC 100%);
      border-color: #4F7DD3;
    }
  </style>
</head>
<body class="bg-[#DFE8F6] text-black font-sans antialiased selection:bg-[#99BBE8] selection:text-black">

  <!-- Toast / Notificación flotante -->
  <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

  <!-- Overlay de carga al consultar BD -->
  <div id="loading-overlay" class="fixed inset-0 z-40 bg-[#99BBE8]/40 backdrop-blur-xs hidden items-center justify-center">
    <div class="bg-white rounded-xl border-2 border-[#99BBE8] shadow-xl px-6 py-5 flex items-center gap-3.5">
      <div class="w-5 h-5 border-2 border-[#15428B] border-t-transparent rounded-full animate-spin"></div>
      <div>
        <p class="text-sm font-bold text-black">Consultando Base de Datos...</p>
        <p class="text-xs text-black/75">Obteniendo estado de carga de la Matriz de Seguimiento</p>
      </div>
    </div>
  </div>

  <!-- Encabezado Institucional (Estilo ExtJS Celeste con Letras Negras) -->
  <header class="ext-header-bg text-black border-b-2 border-[#99BBE8] shadow-sm sticky top-0 z-30">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-3.5">
      <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3.5">
        <!-- Título y Subtítulo -->
        <div class="flex items-start sm:items-center gap-3">
          <div class="p-2 bg-white/80 border border-[#8DB2E3] rounded-lg text-black shrink-0 mt-0.5 sm:mt-0 shadow-xs">
            <i data-lucide="bar-chart-3" class="w-6 h-6 text-[#15428B]"></i>
          </div>
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h1 class="text-base sm:text-lg lg:text-xl font-bold tracking-tight text-black">
                Monitoreo a la Carga de Matriz de Seguimiento
              </h1>
              <span id="badge-periodo" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/90 text-black border border-[#8DB2E3]">
                Ejercicio {{ $ejercicioInicial }}
              </span>
            </div>
            <p class="text-xs sm:text-sm text-black/80 mt-0.5 flex flex-wrap items-center gap-2">
              <span class="font-medium">Gobernación del Estado Zulia • Control de Gestión y Seguimiento de Formas 1–5</span>
              <span class="hidden sm:inline text-black/40">|</span>
              <span id="dataset-badge" class="inline-flex items-center gap-1.5 text-black font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                <span id="dataset-stats-text">Consultando base de datos...</span>
              </span>
            </p>
          </div>
        </div>

        <!-- Consulta BD por Ejercicio y Periodo + Controles Ejecutivos -->
        <div class="flex flex-wrap items-center gap-2">
          <!-- Selector de Ejercicio -->
          <div class="flex items-center gap-1.5 bg-white border border-[#8DB2E3] rounded-lg px-2.5 py-1.5 shadow-xs">
            <i data-lucide="calendar" class="w-4 h-4 text-[#15428B] shrink-0"></i>
            <label for="db-ejercicio" class="text-[11px] font-bold text-black uppercase">Ejercicio:</label>
            <select id="db-ejercicio" class="bg-transparent text-xs sm:text-sm font-bold text-black focus:outline-none cursor-pointer pr-1">
            </select>
          </div>

          <!-- Selector de Periodo / Lapso -->
          <div class="flex items-center gap-1.5 bg-white border border-[#8DB2E3] rounded-lg px-2.5 py-1.5 shadow-xs">
            <i data-lucide="clock" class="w-4 h-4 text-[#15428B] shrink-0"></i>
            <label for="db-lapso" class="text-[11px] font-bold text-black uppercase">Periodo:</label>
            <select id="db-lapso" class="bg-transparent text-xs sm:text-sm font-bold text-black focus:outline-none cursor-pointer pr-1">
            </select>
          </div>

          <button id="btn-consultar-bd" type="button" class="ext-btn-primary inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer">
            <i data-lucide="database" class="w-4 h-4 text-black"></i>
            <span>Consultar</span>
          </button>

          <button id="btn-export-csv" type="button" class="ext-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
            <i data-lucide="download" class="w-4 h-4 text-emerald-700"></i>
            <span>Exportar CSV</span>
          </button>

          <button id="btn-reset-filters" type="button" class="ext-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
            <i data-lucide="rotate-ccw" class="w-4 h-4 text-black"></i>
            <span class="hidden sm:inline">Limpiar</span>
          </button>

          <a href="{{ $urlSelf }}" target="_blank" title="Abrir Dashboard en pestaña nueva" class="ext-btn inline-flex items-center justify-center p-1.5 rounded-lg shadow-xs transition">
            <i data-lucide="external-link" class="w-4 h-4 text-black"></i>
          </a>
        </div>
      </div>
    </div>
  </header>

  <!-- Contenedor Principal -->
  <main class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-5 space-y-5">

    <!-- Panel de Filtros Interactivos en Cascada -->
    <section class="bg-white rounded-xl border border-[#99BBE8] shadow-xs overflow-hidden">
      <div class="ext-subbar-bg px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#99BBE8]">
        <div class="flex items-center gap-2">
          <div class="p-1.5 rounded-md bg-white border border-[#99BBE8] text-black">
            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
          </div>
          <h2 class="text-sm font-bold text-black uppercase tracking-wider">Filtros Interactivos y Segmentación</h2>
          <span id="active-filters-count" class="hidden px-2 py-0.5 text-xs font-bold rounded-full bg-white text-black border border-[#8DB2E3]">0 activos</span>
        </div>

        <!-- Píldoras Rápidas de Estatus de Carga (Formas 2 y 3) -->
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-xs font-semibold text-black mr-1">Estatus Matriz (F2 y F3):</span>
          <button type="button" data-status-pill="ALL" class="status-pill inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-[#99BBE8] text-black border border-[#6D95E0] shadow-xs transition cursor-pointer">
            <span>Todos</span>
            <span id="pill-count-all" class="px-1.5 py-0.2 rounded bg-white/80 text-black text-[11px]">0</span>
          </button>
          <button type="button" data-status-pill="CARGADO" class="status-pill inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-white text-black border border-[#99BBE8] hover:bg-[#DDECFE] transition cursor-pointer">
            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
            <span>CARGADO</span>
            <span id="pill-count-cargado" class="px-1.5 py-0.2 rounded bg-emerald-100 text-black text-[11px]">0</span>
          </button>
          <button type="button" data-status-pill="PENDIENTE" class="status-pill inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-white text-black border border-[#99BBE8] hover:bg-[#DDECFE] transition cursor-pointer">
            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
            <span>PENDIENTE</span>
            <span id="pill-count-pendiente" class="px-1.5 py-0.2 rounded bg-rose-100 text-black text-[11px]">0</span>
          </button>
        </div>
      </div>

      <!-- Grid de Selectores en Cascada -->
      <div class="p-4 sm:p-5">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-3.5">
        <!-- Área Estratégica -->
        <div>
          <label for="filter-area" class="block text-xs font-bold text-black mb-1">Área Estratégica</label>
          <select id="filter-area" class="w-full rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-3 py-1.5 text-xs sm:text-sm text-black focus:border-[#15428B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#99BBE8]/60 transition">
            <option value="">Todas las Áreas</option>
          </select>
        </div>

        <!-- Ámbito -->
        <div>
          <label for="filter-ambito" class="block text-xs font-bold text-black mb-1">Ámbito</label>
          <select id="filter-ambito" class="w-full rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-3 py-1.5 text-xs sm:text-sm text-black focus:border-[#15428B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#99BBE8]/60 transition">
            <option value="">Todos los Ámbitos</option>
          </select>
        </div>

        <!-- Tipo -->
        <div>
          <label for="filter-tipo" class="block text-xs font-bold text-black mb-1">Tipo Institucional</label>
          <select id="filter-tipo" class="w-full rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-3 py-1.5 text-xs sm:text-sm text-black focus:border-[#15428B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#99BBE8]/60 transition">
            <option value="">Todos (Órganos y Entes)</option>
          </select>
        </div>

        <!-- Sector -->
        <div>
          <label for="filter-sector" class="block text-xs font-bold text-black mb-1">Sector Presupuestario</label>
          <select id="filter-sector" class="w-full rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-3 py-1.5 text-xs sm:text-sm text-black focus:border-[#15428B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#99BBE8]/60 transition">
            <option value="">Todos los Sectores</option>
          </select>
        </div>

        <!-- Unidad Ejecutora (Buscador + Datalist / Selector) -->
        <div class="sm:col-span-2 lg:col-span-2">
          <label for="filter-unidad-input" class="block text-xs font-bold text-black mb-1">Unidad Ejecutora (Búsqueda o Selección)</label>
          <div class="relative">
            <input id="filter-unidad-input" list="unidades-datalist" type="text" placeholder="Escriba código o nombre de Unidad Ejecutora..." class="w-full rounded-lg border border-[#99BBE8] bg-[#F5F9FF] pl-9 pr-8 py-1.5 text-xs sm:text-sm text-black placeholder:text-black/45 focus:border-[#15428B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#99BBE8]/60 transition" />
            <i data-lucide="search" class="w-4 h-4 text-black/60 absolute left-3 top-2"></i>
            <button id="clear-unidad-btn" type="button" title="Limpiar Unidad" class="hidden absolute right-2.5 top-2 text-black/60 hover:text-black cursor-pointer">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
            <datalist id="unidades-datalist"></datalist>
          </div>
        </div>
      </div>

      <!-- Filtro por Validación Específica de Formas 1 a 5 -->
      <div class="mt-3.5 pt-3.5 border-t border-[#DFE8F6] flex flex-col md:flex-row md:items-center gap-3">
        <span class="text-xs font-bold text-black shrink-0 flex items-center gap-1.5">
          <i data-lucide="check-square" class="w-3.5 h-3.5 text-[#15428B]"></i>
          Validación por Forma:
        </span>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 w-full">
          <select id="filter-f1" class="rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-2.5 py-1.5 text-xs text-black focus:border-[#15428B] focus:outline-none">
            <option value="">Forma 1: Todas</option>
            <option value="CARGADO">Forma 1: CARGADO</option>
            <option value="PENDIENTE">Forma 1: PENDIENTE</option>
          </select>
          <select id="filter-f2" class="rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-2.5 py-1.5 text-xs text-black focus:border-[#15428B] focus:outline-none">
            <option value="">Forma 2: Todas</option>
            <option value="CARGADO">Forma 2: CARGADO</option>
            <option value="PENDIENTE">Forma 2: PENDIENTE</option>
          </select>
          <select id="filter-f3" class="rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-2.5 py-1.5 text-xs text-black focus:border-[#15428B] focus:outline-none">
            <option value="">Forma 3: Todas</option>
            <option value="CARGADO">Forma 3: CARGADO</option>
            <option value="PENDIENTE">Forma 3: PENDIENTE</option>
          </select>
          <select id="filter-f4" class="rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-2.5 py-1.5 text-xs text-black focus:border-[#15428B] focus:outline-none">
            <option value="">Forma 4: Todas</option>
            <option value="CARGADO">Forma 4: CARGADO</option>
            <option value="PENDIENTE">Forma 4: PENDIENTE</option>
          </select>
          <select id="filter-f5" class="col-span-2 sm:col-span-1 rounded-lg border border-[#99BBE8] bg-[#F5F9FF] px-2.5 py-1.5 text-xs text-black focus:border-[#15428B] focus:outline-none">
            <option value="">Forma 5: Todas</option>
            <option value="CARGADO">Forma 5: CARGADO</option>
            <option value="PENDIENTE">Forma 5: PENDIENTE</option>
          </select>
        </div>
      </div>
      </div>
    </section>

    <!-- Tarjetas KPI Resumen (Recalculadas Dinámicamente) -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
      <!-- KPI 1: Avance General Matriz -->
      <div class="bg-white rounded-xl border border-[#99BBE8] p-4 sm:p-5 shadow-xs hover:shadow-md transition">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-black/75">Avance General Matriz (F2 y F3)</p>
            <div class="mt-2 flex items-baseline gap-2">
              <span id="kpi-matriz-pct" class="text-3xl font-extrabold text-black">0.00%</span>
              <span id="kpi-matriz-avg" class="text-xs font-semibold text-black/70">(Prom: 0.0%)</span>
            </div>
          </div>
          <div class="p-2.5 rounded-lg bg-[#DDECFE] border border-[#99BBE8] text-black">
            <i data-lucide="pie-chart" class="w-5 h-5"></i>
          </div>
        </div>
        <div class="mt-3 w-full bg-[#DFE8F6] rounded-full h-2.5 overflow-hidden">
          <div id="kpi-matriz-bar" class="bg-[#2563EB] h-2.5 rounded-full transition-all duration-500" style="width: 0%"></div>
        </div>
        <p id="kpi-matriz-sub" class="mt-2.5 text-xs text-black font-semibold">
          0 de 0 Acciones Centralizadas Cargadas
        </p>
      </div>

      <!-- KPI 2: Forma 2 (Actividades) -->
      <div class="bg-white rounded-xl border border-[#99BBE8] p-4 sm:p-5 shadow-xs hover:shadow-md transition">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-black/75">Forma 2 • Actividades</p>
            <div class="mt-2 flex items-baseline gap-2">
              <span id="kpi-f2-loaded" class="text-3xl font-extrabold text-black">0</span>
              <span id="kpi-f2-total" class="text-sm font-bold text-black/60">/ 0</span>
            </div>
          </div>
          <div class="p-2.5 rounded-lg bg-[#DDECFE] border border-[#99BBE8] text-black">
            <i data-lucide="layers" class="w-5 h-5"></i>
          </div>
        </div>
        <div class="mt-3 flex items-center justify-between text-xs">
          <span id="kpi-f2-pct" class="font-bold text-black bg-[#DDECFE] border border-[#99BBE8] px-2 py-0.5 rounded">0.00% avance</span>
          <span id="kpi-f2-pending" class="font-bold text-rose-700">0 por cargar</span>
        </div>
        <div class="mt-2 w-full bg-[#DFE8F6] rounded-full h-1.5 overflow-hidden">
          <div id="kpi-f2-bar" class="bg-emerald-600 h-1.5 rounded-full transition-all duration-500" style="width: 0%"></div>
        </div>
      </div>

      <!-- KPI 3: Forma 3 (Actividades) -->
      <div class="bg-white rounded-xl border border-[#99BBE8] p-4 sm:p-5 shadow-xs hover:shadow-md transition">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-black/75">Forma 3 • Actividades</p>
            <div class="mt-2 flex items-baseline gap-2">
              <span id="kpi-f3-loaded" class="text-3xl font-extrabold text-black">0</span>
              <span id="kpi-f3-total" class="text-sm font-bold text-black/60">/ 0</span>
            </div>
          </div>
          <div class="p-2.5 rounded-lg bg-[#DDECFE] border border-[#99BBE8] text-black">
            <i data-lucide="list-checks" class="w-5 h-5"></i>
          </div>
        </div>
        <div class="mt-3 flex items-center justify-between text-xs">
          <span id="kpi-f3-pct" class="font-bold text-black bg-[#DDECFE] border border-[#99BBE8] px-2 py-0.5 rounded">0.00% avance</span>
          <span id="kpi-f3-pending" class="font-bold text-rose-700">0 por cargar</span>
        </div>
        <div class="mt-2 w-full bg-[#DFE8F6] rounded-full h-1.5 overflow-hidden">
          <div id="kpi-f3-bar" class="bg-[#2563EB] h-1.5 rounded-full transition-all duration-500" style="width: 0%"></div>
        </div>
      </div>

      <!-- KPI 4: Unidades Ejecutoras al 100% vs Rezagadas -->
      <div class="bg-white rounded-xl border border-[#99BBE8] p-4 sm:p-5 shadow-xs hover:shadow-md transition">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-black/75">Unidades Ejecutoras</p>
            <div class="mt-2 flex items-baseline gap-2">
              <span id="kpi-ue-complete" class="text-3xl font-extrabold text-black">0</span>
              <span class="text-xs font-bold text-black bg-[#DDECFE] border border-[#99BBE8] px-2 py-0.5 rounded-full">al 100%</span>
            </div>
          </div>
          <div class="p-2.5 rounded-lg bg-[#DDECFE] border border-[#99BBE8] text-black">
            <i data-lucide="building-2" class="w-5 h-5"></i>
          </div>
        </div>
        <div class="mt-3 flex items-center justify-between text-xs">
          <span id="kpi-ue-total" class="text-black font-medium">De 0 unidades evaluadas</span>
          <span id="kpi-ue-lagging" class="font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded">0 rezagadas</span>
        </div>
        <p id="kpi-ue-lagging-names" class="mt-2 text-[11px] text-black/75 truncate" title="">
          Sin unidades rezagadas
        </p>
      </div>
    </section>

    <!-- Visualizaciones Interactivas y Spotlight de Alertas -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
      <!-- Gráfico 1: Cumplimiento por Área Estratégica (Click para filtrar) -->
      <div class="lg:col-span-7 bg-white rounded-xl border border-[#99BBE8] shadow-xs flex flex-col overflow-hidden">
        <div class="ext-subbar-bg px-4 sm:px-5 py-3 border-b border-[#99BBE8] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h3 class="text-sm sm:text-base font-bold text-black">Cumplimiento por Área Estratégica</h3>
            <p class="text-xs text-black/70">Acciones Cargadas vs. Pendientes (Haga clic en una barra para filtrar)</p>
          </div>
          <span class="inline-flex items-center gap-1 text-[11px] font-bold text-black bg-white border border-[#8DB2E3] px-2.5 py-1 rounded-lg self-start">
            <i data-lucide="mouse-pointer-click" class="w-3.5 h-3.5 text-[#15428B]"></i>
            Filtro cruzado activo
          </span>
        </div>
        <div class="p-4 sm:p-5 relative flex-1 min-h-[270px] w-full">
          <canvas id="chart-area-estrategica"></canvas>
        </div>
      </div>

      <!-- Spotlight: Alertas Prioritarias / Unidades con Carga Pendiente -->
      <div class="lg:col-span-5 bg-white rounded-xl border border-[#99BBE8] shadow-xs flex flex-col overflow-hidden">
        <div class="ext-subbar-bg px-4 sm:px-5 py-3 border-b border-[#99BBE8] flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <div class="p-1.5 rounded-lg bg-white border border-[#99BBE8] text-rose-700">
              <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            </div>
            <div>
              <h3 class="text-sm sm:text-base font-bold text-black">Alertas Prioritarias</h3>
              <p class="text-xs text-black/70">Unidades con actividades pendientes por cargar</p>
            </div>
          </div>
          <span id="alerts-badge" class="px-2.5 py-1 rounded-full text-xs font-bold bg-white text-black border border-[#8DB2E3]">0</span>
        </div>

        <div id="priority-alerts-list" class="p-4 flex-1 overflow-y-auto max-h-[290px] space-y-2.5">
          <!-- Renderizado dinámicamente -->
        </div>
      </div>

      <!-- Gráfico 2: Estado de Validación por Forma (Formas 1 a 5) -->
      <div class="lg:col-span-7 bg-white rounded-xl border border-[#99BBE8] shadow-xs flex flex-col overflow-hidden">
        <div class="ext-subbar-bg px-4 sm:px-5 py-3 border-b border-[#99BBE8]">
          <h3 class="text-sm sm:text-base font-bold text-black">Estado de Validación por Forma (Formas 1 a 5)</h3>
          <p class="text-xs text-black/70">Comparativa de Acciones Centralizadas con estatus CARGADO vs. PENDIENTE por instrumento</p>
        </div>
        <div class="p-4 sm:p-5 relative flex-1 min-h-[250px] w-full">
          <canvas id="chart-formas-validacion"></canvas>
        </div>
      </div>

      <!-- Gráfico 3: Distribución por Tipo / Ámbito (Toggleable) -->
      <div class="lg:col-span-5 bg-white rounded-xl border border-[#99BBE8] shadow-xs flex flex-col overflow-hidden">
        <div class="ext-subbar-bg px-4 sm:px-5 py-3 border-b border-[#99BBE8] flex flex-wrap items-center justify-between gap-2">
          <div>
            <h3 id="chart-dist-title" class="text-sm sm:text-base font-bold text-black">Distribución por Tipo Institucional</h3>
            <p id="chart-dist-sub" class="text-xs text-black/70">Actividades cargadas vs. pendientes</p>
          </div>
          <div class="inline-flex rounded-lg bg-white border border-[#99BBE8] p-0.5">
            <button type="button" id="toggle-dist-tipo" class="px-2.5 py-1 rounded-md text-xs font-bold bg-[#C3DAF9] text-black shadow-xs transition cursor-pointer">
              Por Tipo
            </button>
            <button type="button" id="toggle-dist-ambito" class="px-2.5 py-1 rounded-md text-xs font-semibold text-black/75 hover:bg-[#EDF4FD] transition cursor-pointer">
              Por Ámbito
            </button>
          </div>
        </div>
        <div class="p-4 sm:p-5 relative flex-1 min-h-[250px] w-full">
          <canvas id="chart-distribucion"></canvas>
        </div>
      </div>
    </section>

    <!-- Tabla Detallada Interactiva -->
    <section class="bg-white rounded-xl border border-[#99BBE8] shadow-xs overflow-hidden">
      <div class="ext-subbar-bg p-4 sm:p-5 border-b border-[#99BBE8] flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h3 class="text-sm sm:text-base font-bold text-black">Detalle Consolidado por Acción Centralizada</h3>
            <span id="table-count-badge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white text-black border border-[#8DB2E3]">0 registros</span>
          </div>
          <p class="text-xs text-black/70 mt-0.5">Haga clic en cualquier fila para inspeccionar el desglose completo de los 23 campos de la matriz</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <!-- Buscador rápido en tabla -->
          <div class="relative w-full sm:w-64">
            <input id="table-search-input" type="text" placeholder="Buscar código AC, unidad, ámbito..." class="w-full rounded-lg border border-[#8DB2E3] bg-white pl-9 pr-3 py-1.5 text-xs sm:text-sm text-black placeholder:text-black/45 focus:border-[#15428B] focus:outline-none focus:ring-2 focus:ring-[#99BBE8]/60" />
            <i data-lucide="search" class="w-4 h-4 text-black/60 absolute left-3 top-2"></i>
          </div>

          <!-- Selector de filas por página -->
          <select id="page-size-select" class="rounded-lg border border-[#8DB2E3] bg-white px-3 py-1.5 text-xs sm:text-sm text-black font-medium focus:border-[#15428B] focus:outline-none">
            <option value="15">15 por pág.</option>
            <option value="30">30 por pág.</option>
            <option value="50">50 por pág.</option>
            <option value="250">Mostrar todos</option>
          </select>
        </div>
      </div>

      <!-- Contenedor Responsivo de Tabla -->
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-[#EDF4FD] border-b border-[#99BBE8] text-[11px] font-bold uppercase tracking-wider text-black">
              <th class="py-3 px-4 cursor-pointer hover:bg-[#DDECFE] select-none" data-sort="Unidad Ejecutora">
                <div class="flex items-center gap-1">Unidad Ejecutora <i data-lucide="arrow-up-down" class="w-3 h-3"></i></div>
              </th>
              <th class="py-3 px-3 cursor-pointer hover:bg-[#DDECFE] select-none" data-sort="Accion Centralizada">
                <div class="flex items-center gap-1">Acción Centralizada <i data-lucide="arrow-up-down" class="w-3 h-3"></i></div>
              </th>
              <th class="py-3 px-3 cursor-pointer hover:bg-[#DDECFE] select-none" data-sort="Area Estrategica">
                <div class="flex items-center gap-1">Área Estratégica <i data-lucide="arrow-up-down" class="w-3 h-3"></i></div>
              </th>
              <th class="py-3 px-3 cursor-pointer hover:bg-[#DDECFE] select-none" data-sort="Tipo">
                <div class="flex items-center gap-1">Tipo / Sec. <i data-lucide="arrow-up-down" class="w-3 h-3"></i></div>
              </th>
              <th class="py-3 px-3 text-center cursor-pointer hover:bg-[#DDECFE] select-none" data-sort="Porcentaje de Carga de Forma 2">
                <div class="flex items-center justify-center gap-1">Forma 2 <i data-lucide="arrow-up-down" class="w-3 h-3"></i></div>
              </th>
              <th class="py-3 px-3 text-center cursor-pointer hover:bg-[#DDECFE] select-none" data-sort="Porcentaje de Carga de Forma 3">
                <div class="flex items-center justify-center gap-1">Forma 3 <i data-lucide="arrow-up-down" class="w-3 h-3"></i></div>
              </th>
              <th class="py-3 px-3 text-center">Validación F1–F5</th>
              <th class="py-3 px-4 text-right cursor-pointer hover:bg-[#DDECFE] select-none" data-sort="Estatus de Carga(Formas 2 y 3)">
                <div class="flex items-center justify-end gap-1">Estatus Matriz <i data-lucide="arrow-up-down" class="w-3 h-3"></i></div>
              </th>
            </tr>
          </thead>
          <tbody id="data-table-body" class="divide-y divide-[#DFE8F6] text-xs sm:text-sm text-black">
            <!-- Filas generadas por JS -->
          </tbody>
        </table>
      </div>

      <!-- Paginación -->
      <div class="px-4 sm:px-5 py-3 bg-[#DFE8F6]/70 border-t border-[#99BBE8] flex flex-col sm:flex-row items-center justify-between gap-3">
        <p id="pagination-info" class="text-xs font-medium text-black">Mostrando 0 a 0 de 0 registros</p>
        <div class="flex items-center gap-1.5">
          <button id="btn-prev-page" type="button" class="ext-btn px-3 py-1 rounded-lg text-xs font-semibold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
            Anterior
          </button>
          <span id="page-indicator" class="px-3 py-1 text-xs font-bold text-black">Página 1 de 1</span>
          <button id="btn-next-page" type="button" class="ext-btn px-3 py-1 rounded-lg text-xs font-semibold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
            Siguiente
          </button>
        </div>
      </div>
    </section>
  </main>

  <!-- Modal / Drawer de Inspección Detallada de Fila -->
  <div id="detail-modal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div id="modal-backdrop" class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs transition-opacity"></div>

    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
      <div class="w-screen max-w-2xl bg-white shadow-2xl border-l-2 border-[#99BBE8] flex flex-col h-full">
        <div class="ext-header-bg px-6 py-4 text-black border-b-2 border-[#99BBE8] flex items-start justify-between gap-4">
          <div>
            <div class="flex items-center gap-2">
              <span id="modal-ac-code" class="px-2.5 py-0.5 rounded bg-white border border-[#8DB2E3] text-black text-xs font-bold tracking-wide">AC00000000000</span>
              <span id="modal-status-badge" class="px-2.5 py-0.5 rounded-full text-xs font-bold">CARGADO</span>
            </div>
            <h2 id="modal-title" class="text-base sm:text-lg font-bold text-black mt-2 leading-snug">Unidad Ejecutora</h2>
            <p id="modal-subtitle" class="text-xs text-black/75 font-medium mt-0.5">Ejercicio • Periodo</p>
          </div>
          <button id="btn-close-modal" type="button" class="ext-btn p-2 rounded-lg transition cursor-pointer">
            <i data-lucide="x" class="w-5 h-5 text-black"></i>
          </button>
        </div>

        <div id="modal-body" class="flex-1 overflow-y-auto p-6 space-y-6 bg-[#F8FBFF]"></div>

        <div class="px-6 py-3.5 bg-[#DFE8F6] border-t border-[#99BBE8] flex items-center justify-between">
          <button id="btn-filter-this-ue" type="button" class="ext-btn-primary inline-flex items-center gap-2 px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
            <i data-lucide="filter" class="w-4 h-4 text-black"></i>
            <span>Filtrar tabla por esta Unidad</span>
          </button>
          <button id="btn-close-modal-footer" type="button" class="ext-btn px-4 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
            Cerrar Ficha
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    const CONFIG_BD = {
      urlDatos: '{!! $urlDatos !!}',
      ejercicios: {!! $ejerciciosJson !!},
      lapsosPorEjercicio: {!! $lapsosJson !!},
      ejercicioInicial: {{ (int) $ejercicioInicial }},
      lapsoInicial: '{!! $lapsoInicial !!}'
    };

    const COLUMNAS_MATRIZ = [
      'Ejercicio', 'Periodo', 'Unidad Ejecutora', 'Accion Centralizada', 'Area Estrategica',
      'Ambito', 'Tipo', 'Sector', 'Validación de Forma 1', 'Validación de Forma 2',
      'Total Actividades Forma 2', 'Actividades Cargadas de Forma 2', 'Actividades x Cargar de Forma 2',
      'Porcentaje de Carga de Forma 2', 'Validación de Forma 3', 'Total Actividades Forma 3',
      'Actividades Cargadas de Forma 3', 'Actividades x Cargar de Forma 3', 'Porcentaje de Carga de Forma 3',
      'Validación de Forma 4', 'Validación de Forma 5', 'Estatus de Carga(Formas 2 y 3)',
      'Porcentaje de Carga Matriz(Formas 2 y 3)'
    ];

    let state = {
      ejercicioActual: CONFIG_BD.ejercicioInicial,
      periodoActual: '',
      records: [],
      filteredRecords: [],
      filters: {
        status: 'ALL',
        area: '',
        ambito: '',
        tipo: '',
        sector: '',
        unidad: '',
        f1: '',
        f2: '',
        f3: '',
        f4: '',
        f5: '',
        tableSearch: ''
      },
      sort: {
        col: 'Estatus de Carga(Formas 2 y 3)',
        dir: 'desc'
      },
      pagination: {
        page: 1,
        pageSize: 15
      },
      distChartMode: 'tipo',
      charts: {
        area: null,
        formas: null,
        dist: null
      }
    };

    function normalizeText(val) {
      if (val === null || val === undefined) return '';
      return String(val).trim();
    }

    function escapeHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function cleanAreaName(area) {
      const s = normalizeText(area).toUpperCase();
      if (s === 'SEGURIDAD, DEFENCIÓN Y PREVENCIÓN') return 'SEGURIDAD, DEFENSA Y PREVENCIÓN';
      return s;
    }

    function setLoading(show) {
      const overlay = document.getElementById('loading-overlay');
      if (show) {
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
      } else {
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
      }
    }

    function parseRowsToRecords(cols, rows) {
      return rows
        .filter(r => r && r.length >= 10 && r[2] !== undefined && r[2] !== null && String(r[2]).trim() !== '')
        .map((r, idx) => {
          const obj = {};
          cols.forEach((colName, cIdx) => {
            obj[colName] = r[cIdx];
          });
          obj._id = idx + 1;
          obj['Ejercicio'] = Number(obj['Ejercicio']) || state.ejercicioActual;
          obj['Periodo'] = normalizeText(obj['Periodo']) || state.periodoActual;
          obj['Unidad Ejecutora'] = normalizeText(obj['Unidad Ejecutora']).replace(/\s+/g, ' ');
          obj['Accion Centralizada'] = normalizeText(obj['Accion Centralizada']);
          obj['Area Estrategica'] = cleanAreaName(obj['Area Estrategica']);
          obj['Ambito'] = normalizeText(obj['Ambito']).toUpperCase();
          obj['Tipo'] = normalizeText(obj['Tipo']).toUpperCase();
          obj['Sector'] = normalizeText(obj['Sector']);

          ['Validación de Forma 1', 'Validación de Forma 2', 'Validación de Forma 3', 'Validación de Forma 4', 'Validación de Forma 5', 'Estatus de Carga(Formas 2 y 3)'].forEach(k => {
            obj[k] = normalizeText(obj[k]).toUpperCase() || 'PENDIENTE';
          });

          obj['Total Actividades Forma 2'] = Number(obj['Total Actividades Forma 2']) || 0;
          obj['Actividades Cargadas de Forma 2'] = Number(obj['Actividades Cargadas de Forma 2']) || 0;
          obj['Actividades x Cargar de Forma 2'] = Number(obj['Actividades x Cargar de Forma 2']) || 0;
          obj['Porcentaje de Carga de Forma 2'] = Number(obj['Porcentaje de Carga de Forma 2']) || 0;

          obj['Total Actividades Forma 3'] = Number(obj['Total Actividades Forma 3']) || 0;
          obj['Actividades Cargadas de Forma 3'] = Number(obj['Actividades Cargadas de Forma 3']) || 0;
          obj['Actividades x Cargar de Forma 3'] = Number(obj['Actividades x Cargar de Forma 3']) || 0;
          obj['Porcentaje de Carga de Forma 3'] = Number(obj['Porcentaje de Carga de Forma 3']) || 0;
          obj['Porcentaje de Carga Matriz(Formas 2 y 3)'] = Number(obj['Porcentaje de Carga Matriz(Formas 2 y 3)']) || 0;

          return obj;
        });
    }

    function showToast(message, type = 'info') {
      const container = document.getElementById('toast-container');
      const toast = document.createElement('div');
      const colors = {
        success: 'bg-[#DDECFE] text-black border-[#6D95E0]',
        error: 'bg-rose-100 text-black border-rose-400',
        info: 'bg-[#C3DAF9] text-black border-[#8DB2E3]'
      };
      const iconName = type === 'success' ? 'check-circle-2' : type === 'error' ? 'alert-circle' : 'info';

      toast.className = `pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-xl border shadow-xl text-xs sm:text-sm font-medium transition-all duration-300 transform translate-y-2 opacity-0 ${colors[type] || colors.info}`;
      toast.innerHTML = `<i data-lucide="${iconName}" class="w-4 h-4 shrink-0"></i><span>${escapeHtml(message)}</span>`;
      container.appendChild(toast);
      lucide.createIcons({ root: toast });

      requestAnimationFrame(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
      });

      setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
      }, 3800);
    }

    // Poblar selectores de Ejercicio Fiscal y Periodo (Lapso) desde la BD
    function initDbSelectors() {
      const selEf = document.getElementById('db-ejercicio');
      selEf.innerHTML = CONFIG_BD.ejercicios.map(ef =>
        `<option value="${ef}" class="text-black bg-white">${ef}</option>`
      ).join('');
      selEf.value = String(CONFIG_BD.ejercicioInicial);

      populateLapsosForEjercicio(CONFIG_BD.ejercicioInicial, CONFIG_BD.lapsoInicial);
    }

    function populateLapsosForEjercicio(ejercicio, preferredLapsoId = null) {
      const selLapso = document.getElementById('db-lapso');
      const lapsos = CONFIG_BD.lapsosPorEjercicio[ejercicio] || [];

      let optionsHtml = `<option value="0" class="text-black bg-white">Todos los Periodos</option>`;
      optionsHtml += lapsos.map(l =>
        `<option value="${l.id}" class="text-black bg-white">${escapeHtml(l.de_lapso)}</option>`
      ).join('');
      selLapso.innerHTML = optionsHtml;

      if (preferredLapsoId && lapsos.some(l => String(l.id) === String(preferredLapsoId))) {
        selLapso.value = String(preferredLapsoId);
      } else if (lapsos.length > 0) {
        selLapso.value = String(lapsos[lapsos.length - 1].id);
      } else {
        selLapso.value = '0';
      }
    }

    // Consulta en vivo al endpoint Laravel (PostgreSQL)
    async function cargarDatosDesdeBD(mostrarNotificacion = true) {
      const ejercicio = document.getElementById('db-ejercicio').value;
      const idLapso = document.getElementById('db-lapso').value;

      setLoading(true);
      try {
        const params = new URLSearchParams({ ejercicio, id_tab_lapso: idLapso });
        const resp = await fetch(`${CONFIG_BD.urlDatos}?${params.toString()}`, {
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });

        if (resp.status === 403 || resp.status === 401) {
          showToast('Su sesión ha expirado. Recargue e inicie sesión nuevamente.', 'error');
          return;
        }

        const payload = await resp.json();
        if (!payload || !payload.success) {
          showToast(payload?.message || 'Error al consultar la base de datos.', 'error');
          return;
        }

        state.ejercicioActual = payload.ejercicio;
        state.periodoActual = payload.periodo;
        state.records = parseRowsToRecords(payload.cols || COLUMNAS_MATRIZ, payload.rows || []);

        resetAllFilters(false);
        populateFilterOptions();
        updateDatasetHeaderInfo('Base de Datos en vivo');
        applyFiltersAndRender();

        if (mostrarNotificacion) {
          showToast(`Cargados ${state.records.length} registros (${payload.ejercicio} • ${payload.periodo}).`, 'success');
        }
      } catch (err) {
        console.error(err);
        showToast('No fue posible conectar con el servidor para cargar los datos.', 'error');
      } finally {
        setLoading(false);
      }
    }

    function populateFilterOptions() {
      const records = state.records;
      const areas = [...new Set(records.map(r => r['Area Estrategica']).filter(Boolean))].sort();
      const ambitos = [...new Set(records.map(r => r['Ambito']).filter(Boolean))].sort();
      const tipos = [...new Set(records.map(r => r['Tipo']).filter(Boolean))].sort();
      const sectores = [...new Set(records.map(r => r['Sector']).filter(v => v !== '' && v !== null))].sort((a, b) => Number(a) - Number(b));
      const unidades = [...new Set(records.map(r => r['Unidad Ejecutora']).filter(Boolean))].sort();

      fillSelect('filter-area', areas, 'Todas las Áreas Estratégicas');
      fillSelect('filter-ambito', ambitos, 'Todos los Ámbitos');
      fillSelect('filter-tipo', tipos, 'Todos (Órganos y Entes)');
      fillSelect('filter-sector', sectores, 'Todos los Sectores', v => `Sector ${v}`);

      const datalist = document.getElementById('unidades-datalist');
      datalist.innerHTML = unidades.map(u => `<option value="${escapeHtml(u)}"></option>`).join('');
    }

    function fillSelect(id, values, defaultLabel, labelFormatter = v => v) {
      const select = document.getElementById(id);
      const currentVal = select.value;
      select.innerHTML = `<option value="">${escapeHtml(defaultLabel)}</option>` +
        values.map(v => `<option value="${escapeHtml(v)}">${escapeHtml(labelFormatter(v))}</option>`).join('');
      if (values.map(String).includes(String(currentVal))) {
        select.value = currentVal;
      }
    }

    function updateCascadingOptions() {
      const f = state.filters;
      const subsetForAmbito = state.records.filter(r => (!f.area || r['Area Estrategica'] === f.area) && (!f.tipo || r['Tipo'] === f.tipo));
      const ambitos = [...new Set(subsetForAmbito.map(r => r['Ambito']).filter(Boolean))].sort();
      fillSelect('filter-ambito', ambitos, 'Todos los Ámbitos');

      const subsetForUE = state.records.filter(r =>
        (!f.area || r['Area Estrategica'] === f.area) &&
        (!f.ambito || r['Ambito'] === f.ambito) &&
        (!f.tipo || r['Tipo'] === f.tipo) &&
        (!f.sector || String(r['Sector']) === String(f.sector))
      );
      const unidades = [...new Set(subsetForUE.map(r => r['Unidad Ejecutora']).filter(Boolean))].sort();
      const datalist = document.getElementById('unidades-datalist');
      datalist.innerHTML = unidades.map(u => `<option value="${escapeHtml(u)}"></option>`).join('');
    }

    function applyFiltersAndRender() {
      const f = state.filters;

      const baseFiltered = state.records.filter(r => {
        if (f.area && r['Area Estrategica'] !== f.area) return false;
        if (f.ambito && r['Ambito'] !== f.ambito) return false;
        if (f.tipo && r['Tipo'] !== f.tipo) return false;
        if (f.sector && String(r['Sector']) !== String(f.sector)) return false;
        if (f.unidad && !r['Unidad Ejecutora'].toLowerCase().includes(f.unidad.toLowerCase())) return false;
        if (f.f1 && r['Validación de Forma 1'] !== f.f1) return false;
        if (f.f2 && r['Validación de Forma 2'] !== f.f2) return false;
        if (f.f3 && r['Validación de Forma 3'] !== f.f3) return false;
        if (f.f4 && r['Validación de Forma 4'] !== f.f4) return false;
        if (f.f5 && r['Validación de Forma 5'] !== f.f5) return false;
        if (f.tableSearch) {
          const q = f.tableSearch.toLowerCase();
          const hay = `${r['Unidad Ejecutora']} ${r['Accion Centralizada']} ${r['Area Estrategica']} ${r['Ambito']} ${r['Tipo']} ${r['Sector']} ${r['Periodo']}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      const countAll = baseFiltered.length;
      const countCargado = baseFiltered.filter(r => r['Estatus de Carga(Formas 2 y 3)'] === 'CARGADO').length;
      const countPendiente = baseFiltered.filter(r => r['Estatus de Carga(Formas 2 y 3)'] === 'PENDIENTE').length;

      document.getElementById('pill-count-all').textContent = countAll;
      document.getElementById('pill-count-cargado').textContent = countCargado;
      document.getElementById('pill-count-pendiente').textContent = countPendiente;

      let finalFiltered = baseFiltered;
      if (f.status !== 'ALL') {
        finalFiltered = baseFiltered.filter(r => r['Estatus de Carga(Formas 2 y 3)'] === f.status);
      }

      const { col, dir } = state.sort;
      finalFiltered.sort((a, b) => {
        let va = a[col];
        let vb = b[col];
        if (typeof va === 'number' && typeof vb === 'number') {
          return dir === 'asc' ? va - vb : vb - va;
        }
        va = String(va || '');
        vb = String(vb || '');
        return dir === 'asc' ? va.localeCompare(vb, 'es') : vb.localeCompare(va, 'es');
      });

      state.filteredRecords = finalFiltered;

      updateActiveFilterBadge();
      updateCascadingOptions();
      renderKPIs(finalFiltered);
      renderPriorityAlerts(finalFiltered);
      renderCharts(finalFiltered);
      renderTable();
    }

    function updateActiveFilterBadge() {
      const f = state.filters;
      let count = 0;
      if (f.status !== 'ALL') count++;
      if (f.area) count++;
      if (f.ambito) count++;
      if (f.tipo) count++;
      if (f.sector) count++;
      if (f.unidad) count++;
      if (f.f1) count++;
      if (f.f2) count++;
      if (f.f3) count++;
      if (f.f4) count++;
      if (f.f5) count++;
      if (f.tableSearch) count++;

      const badge = document.getElementById('active-filters-count');
      if (count > 0) {
        badge.textContent = `${count} ${count === 1 ? 'filtro activo' : 'filtros activos'}`;
        badge.classList.remove('hidden');
      } else {
        badge.classList.add('hidden');
      }
    }

    function renderKPIs(data) {
      const totalAC = data.length;
      const loadedAC = data.filter(r => r['Estatus de Carga(Formas 2 y 3)'] === 'CARGADO').length;
      const pctAC = totalAC > 0 ? (loadedAC / totalAC) * 100 : 0;
      const avgMatriz = totalAC > 0
        ? data.reduce((acc, r) => acc + r['Porcentaje de Carga Matriz(Formas 2 y 3)'], 0) / totalAC
        : 0;

      document.getElementById('kpi-matriz-pct').textContent = `${pctAC.toFixed(2)}%`;
      document.getElementById('kpi-matriz-avg').textContent = `(Prom: ${avgMatriz.toFixed(1)}%)`;
      document.getElementById('kpi-matriz-bar').style.width = `${Math.min(100, pctAC)}%`;
      document.getElementById('kpi-matriz-sub').textContent = `${loadedAC.toLocaleString('es-VE')} de ${totalAC.toLocaleString('es-VE')} Acciones Centralizadas Cargadas`;

      const f2Total = data.reduce((s, r) => s + r['Total Actividades Forma 2'], 0);
      const f2Loaded = data.reduce((s, r) => s + r['Actividades Cargadas de Forma 2'], 0);
      const f2Pending = data.reduce((s, r) => s + r['Actividades x Cargar de Forma 2'], 0);
      const f2Pct = f2Total > 0 ? (f2Loaded / f2Total) * 100 : 0;

      document.getElementById('kpi-f2-loaded').textContent = f2Loaded.toLocaleString('es-VE');
      document.getElementById('kpi-f2-total').textContent = `/ ${f2Total.toLocaleString('es-VE')}`;
      document.getElementById('kpi-f2-pct').textContent = `${f2Pct.toFixed(2)}% avance`;
      document.getElementById('kpi-f2-pending').textContent = `${f2Pending.toLocaleString('es-VE')} por cargar`;
      document.getElementById('kpi-f2-bar').style.width = `${Math.min(100, f2Pct)}%`;

      const f3Total = data.reduce((s, r) => s + r['Total Actividades Forma 3'], 0);
      const f3Loaded = data.reduce((s, r) => s + r['Actividades Cargadas de Forma 3'], 0);
      const f3Pending = data.reduce((s, r) => s + r['Actividades x Cargar de Forma 3'], 0);
      const f3Pct = f3Total > 0 ? (f3Loaded / f3Total) * 100 : 0;

      document.getElementById('kpi-f3-loaded').textContent = f3Loaded.toLocaleString('es-VE');
      document.getElementById('kpi-f3-total').textContent = `/ ${f3Total.toLocaleString('es-VE')}`;
      document.getElementById('kpi-f3-pct').textContent = `${f3Pct.toFixed(2)}% avance`;
      document.getElementById('kpi-f3-pending').textContent = `${f3Pending.toLocaleString('es-VE')} por cargar`;
      document.getElementById('kpi-f3-bar').style.width = `${Math.min(100, f3Pct)}%`;

      const ueMap = new Map();
      data.forEach(r => {
        const ue = r['Unidad Ejecutora'];
        if (!ueMap.has(ue)) {
          ueMap.set(ue, { totalAC: 0, loadedAC: 0, pendingAct: 0 });
        }
        const entry = ueMap.get(ue);
        entry.totalAC++;
        if (r['Estatus de Carga(Formas 2 y 3)'] === 'CARGADO') entry.loadedAC++;
        entry.pendingAct += (r['Actividades x Cargar de Forma 2'] + r['Actividades x Cargar de Forma 3']);
      });

      const totalUE = ueMap.size;
      const laggingUEs = [];
      let completeUE = 0;

      ueMap.forEach((val, key) => {
        if (val.loadedAC === val.totalAC && val.pendingAct === 0) {
          completeUE++;
        } else {
          laggingUEs.push(key);
        }
      });

      document.getElementById('kpi-ue-complete').textContent = completeUE.toLocaleString('es-VE');
      document.getElementById('kpi-ue-total').textContent = `De ${totalUE.toLocaleString('es-VE')} unidades evaluadas`;
      document.getElementById('kpi-ue-lagging').textContent = `${laggingUEs.length} ${laggingUEs.length === 1 ? 'rezagada' : 'rezagadas'}`;

      const namesEl = document.getElementById('kpi-ue-lagging-names');
      if (laggingUEs.length > 0) {
        const shortNames = laggingUEs.map(u => u.replace(/^\d+-/, ''));
        namesEl.textContent = `Pendientes: ${shortNames.join(', ')}`;
        namesEl.title = shortNames.join(' | ');
        namesEl.classList.remove('text-black/75');
        namesEl.classList.add('text-rose-700', 'font-semibold');
      } else {
        namesEl.textContent = '100% de las unidades filtradas sin rezagos';
        namesEl.title = '';
        namesEl.classList.remove('text-rose-700', 'font-semibold');
        namesEl.classList.add('text-black/75');
      }
    }

    function renderPriorityAlerts(data) {
      const container = document.getElementById('priority-alerts-list');
      const badge = document.getElementById('alerts-badge');

      const pendingMap = new Map();
      data.forEach(r => {
        const p2 = r['Actividades x Cargar de Forma 2'];
        const p3 = r['Actividades x Cargar de Forma 3'];
        if (p2 > 0 || p3 > 0 || r['Estatus de Carga(Formas 2 y 3)'] === 'PENDIENTE') {
          const ue = r['Unidad Ejecutora'];
          if (!pendingMap.has(ue)) {
            pendingMap.set(ue, { ue, acCount: 0, p2: 0, p3: 0, sector: r['Sector'], tipo: r['Tipo'] });
          }
          const item = pendingMap.get(ue);
          item.acCount++;
          item.p2 += p2;
          item.p3 += p3;
        }
      });

      const alerts = Array.from(pendingMap.values()).sort((a, b) => (b.p2 + b.p3) - (a.p2 + a.p3));
      badge.textContent = `${alerts.length} ${alerts.length === 1 ? 'Unidad' : 'Unidades'}`;

      if (alerts.length === 0) {
        container.innerHTML = `
          <div class="h-full min-h-[210px] flex flex-col items-center justify-center text-center p-6 bg-emerald-50/50 rounded-xl border border-emerald-100">
            <div class="p-3 rounded-full bg-emerald-100 text-emerald-600 mb-2">
              <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
            <p class="text-sm font-bold text-emerald-900">¡Cumplimiento Total en la Vista Actual!</p>
            <p class="text-xs text-emerald-700 mt-1">No existen unidades con actividades pendientes por cargar en Formas 2 y 3 bajo los filtros seleccionados.</p>
          </div>
        `;
        lucide.createIcons({ root: container });
        return;
      }

      container.innerHTML = alerts.map(a => `
        <div data-filter-ue="${escapeHtml(a.ue)}" class="alert-ue-card group p-3.5 rounded-xl border border-rose-200 bg-rose-50/50 hover:bg-[#DDECFE]/70 hover:border-[#8DB2E3] transition cursor-pointer">
          <div class="flex items-start justify-between gap-2">
            <p class="text-xs font-bold text-black group-hover:text-black transition leading-snug">
              ${escapeHtml(a.ue)}
            </p>
            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-600 text-white">
              ${a.p2 + a.p3} act. pend.
            </span>
          </div>
          <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-black/80">
            <span class="font-medium">${a.acCount} ${a.acCount === 1 ? 'Acción Centralizada' : 'Acciones Centralizadas'}</span>
            <div class="flex items-center gap-2">
              <span class="px-2 py-0.5 rounded bg-white border border-rose-200 text-rose-700 font-semibold">F2: ${a.p2} pend.</span>
              <span class="px-2 py-0.5 rounded bg-white border border-rose-200 text-rose-700 font-semibold">F3: ${a.p3} pend.</span>
            </div>
          </div>
        </div>
      `).join('');

      container.querySelectorAll('.alert-ue-card').forEach(card => {
        card.addEventListener('click', () => {
          const ueName = card.getAttribute('data-filter-ue');
          const input = document.getElementById('filter-unidad-input');
          input.value = ueName;
          state.filters.unidad = ueName;
          document.getElementById('clear-unidad-btn').classList.remove('hidden');
          state.pagination.page = 1;
          applyFiltersAndRender();
          showToast(`Filtrado por: ${ueName.substring(0, 42)}...`, 'info');
        });
      });
    }

    function renderCharts(data) {
      renderAreaChart(data);
      renderFormasChart(data);
      renderDistChart(data);
    }

    function renderAreaChart(data) {
      const ctx = document.getElementById('chart-area-estrategica').getContext('2d');
      const areaStats = new Map();

      data.forEach(r => {
        const area = r['Area Estrategica'] || 'SIN ÁREA';
        if (!areaStats.has(area)) areaStats.set(area, { cargado: 0, pendiente: 0 });
        if (r['Estatus de Carga(Formas 2 y 3)'] === 'CARGADO') areaStats.get(area).cargado++;
        else areaStats.get(area).pendiente++;
      });

      const labels = Array.from(areaStats.keys());
      const cargadoData = labels.map(l => areaStats.get(l).cargado);
      const pendienteData = labels.map(l => areaStats.get(l).pendiente);

      if (state.charts.area) state.charts.area.destroy();

      state.charts.area = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels.map(l => l.length > 34 ? l.substring(0, 32) + '…' : l),
          fullLabels: labels,
          datasets: [
            {
              label: 'Cargado (100%)',
              data: cargadoData,
              backgroundColor: '#10B981',
              borderRadius: 6,
              barPercentage: 0.68
            },
            {
              label: 'Pendiente',
              data: pendienteData,
              backgroundColor: '#EF4444',
              borderRadius: 6,
              barPercentage: 0.68
            }
          ]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          onClick: (evt, elements, chart) => {
            if (elements.length > 0) {
              const idx = elements[0].index;
              const clickedArea = chart.data.fullLabels[idx];
              const select = document.getElementById('filter-area');
              if (state.filters.area === clickedArea) {
                state.filters.area = '';
                select.value = '';
                showToast('Filtro de Área Estratégica removido', 'info');
              } else {
                state.filters.area = clickedArea;
                select.value = clickedArea;
                showToast(`Área filtrada: ${clickedArea}`, 'info');
              }
              state.pagination.page = 1;
              applyFiltersAndRender();
            }
          },
          plugins: {
            legend: {
              position: 'top',
              labels: { boxWidth: 12, color: '#000000', font: { family: 'Inter', size: 11, weight: '600' } }
            },
            tooltip: {
              callbacks: {
                title: (items) => items[0].chart.data.fullLabels[items[0].dataIndex]
              }
            }
          },
          scales: {
            x: {
              stacked: true,
              grid: { color: '#DFE8F6' },
              ticks: { color: '#000000', font: { family: 'Inter', size: 11 }, precision: 0 }
            },
            y: {
              stacked: true,
              grid: { display: false },
              ticks: { font: { family: 'Inter', size: 11, weight: '600' }, color: '#000000' }
            }
          }
        }
      });
    }

    function renderFormasChart(data) {
      const ctx = document.getElementById('chart-formas-validacion').getContext('2d');
      const formasKeys = [
        'Validación de Forma 1',
        'Validación de Forma 2',
        'Validación de Forma 3',
        'Validación de Forma 4',
        'Validación de Forma 5'
      ];
      const labels = ['Forma 1', 'Forma 2', 'Forma 3', 'Forma 4', 'Forma 5'];

      const cargados = formasKeys.map(k => data.filter(r => r[k] === 'CARGADO').length);
      const pendientes = formasKeys.map(k => data.filter(r => r[k] === 'PENDIENTE').length);

      if (state.charts.formas) state.charts.formas.destroy();

      state.charts.formas = new Chart(ctx, {
        type: 'bar',
        data: {
          labels,
          datasets: [
            {
              label: 'Validado / CARGADO',
              data: cargados,
              backgroundColor: '#2563EB',
              borderRadius: 6,
              barPercentage: 0.7
            },
            {
              label: 'Por Validar / PENDIENTE',
              data: pendientes,
              backgroundColor: '#F59E0B',
              borderRadius: 6,
              barPercentage: 0.7
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'top',
              labels: { boxWidth: 12, color: '#000000', font: { family: 'Inter', size: 11, weight: '600' } }
            }
          },
          scales: {
            x: {
              grid: { display: false },
              ticks: { font: { family: 'Inter', size: 12, weight: '600' }, color: '#000000' }
            },
            y: {
              beginAtZero: true,
              grid: { color: '#DFE8F6' },
              ticks: { color: '#000000', font: { family: 'Inter', size: 11 }, precision: 0 }
            }
          }
        }
      });
    }

    function renderDistChart(data) {
      const ctx = document.getElementById('chart-distribucion').getContext('2d');
      const isTipo = state.distChartMode === 'tipo';

      document.getElementById('chart-dist-title').textContent = isTipo
        ? 'Distribución por Tipo (Órganos vs. Entes)'
        : 'Top Ámbitos por Volumen de Actividades';
      document.getElementById('chart-dist-sub').textContent = isTipo
        ? 'Total actividades (F2 + F3) cargadas vs. pendientes'
        : 'Actividades cargadas vs. pendientes por Ámbito';

      if (state.charts.dist) state.charts.dist.destroy();

      if (isTipo) {
        const groups = new Map();
        data.forEach(r => {
          const key = r['Tipo'] || 'OTRO';
          if (!groups.has(key)) groups.set(key, { loaded: 0, pending: 0 });
          groups.get(key).loaded += r['Actividades Cargadas de Forma 2'] + r['Actividades Cargadas de Forma 3'];
          groups.get(key).pending += r['Actividades x Cargar de Forma 2'] + r['Actividades x Cargar de Forma 3'];
        });

        const labels = Array.from(groups.keys());
        const loaded = labels.map(l => groups.get(l).loaded);
        const pending = labels.map(l => groups.get(l).pending);

        state.charts.dist = new Chart(ctx, {
          type: 'bar',
          data: {
            labels,
            datasets: [
              {
                label: 'Actividades Cargadas (F2+F3)',
                data: loaded,
                backgroundColor: '#10B981',
                borderRadius: 6
              },
              {
                label: 'Actividades Pendientes (F2+F3)',
                data: pending,
                backgroundColor: '#EF4444',
                borderRadius: 6
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { position: 'top', labels: { boxWidth: 12, color: '#000000', font: { family: 'Inter', size: 11, weight: '600' } } }
            },
            scales: {
              x: { grid: { display: false }, ticks: { color: '#000000', font: { family: 'Inter', size: 12, weight: '600' } } },
              y: { beginAtZero: true, grid: { color: '#DFE8F6' }, ticks: { color: '#000000' } }
            }
          }
        });
      } else {
        const groups = new Map();
        data.forEach(r => {
          const key = r['Ambito'] || 'SIN ÁMBITO';
          if (!groups.has(key)) groups.set(key, { loaded: 0, pending: 0 });
          groups.get(key).loaded += r['Actividades Cargadas de Forma 2'] + r['Actividades Cargadas de Forma 3'];
          groups.get(key).pending += r['Actividades x Cargar de Forma 2'] + r['Actividades x Cargar de Forma 3'];
        });

        const sorted = Array.from(groups.entries())
          .sort((a, b) => (b[1].loaded + b[1].pending) - (a[1].loaded + a[1].pending))
          .slice(0, 7);

        const labels = sorted.map(s => s[0].length > 24 ? s[0].substring(0, 22) + '…' : s[0]);
        const fullLabels = sorted.map(s => s[0]);

        state.charts.dist = new Chart(ctx, {
          type: 'doughnut',
          data: {
            labels,
            fullLabels,
            datasets: [{
              data: sorted.map(s => s[1].loaded + s[1].pending),
              backgroundColor: ['#2563EB', '#10B981', '#6366F1', '#0EA5E9', '#F59E0B', '#8B5CF6', '#EC4899'],
              borderWidth: 2,
              borderColor: '#FFFFFF'
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
              legend: {
                position: 'right',
                labels: { boxWidth: 10, color: '#000000', font: { family: 'Inter', size: 10, weight: '600' } }
              },
              tooltip: {
                callbacks: {
                  title: (items) => items[0].chart.data.fullLabels[items[0].dataIndex]
                }
              }
            }
          }
        });
      }
    }

    function renderTable() {
      const tbody = document.getElementById('data-table-body');
      const total = state.filteredRecords.length;
      const { page, pageSize } = state.pagination;

      document.getElementById('table-count-badge').textContent = `${total} ${total === 1 ? 'registro' : 'registros'}`;

      const totalPages = Math.max(1, Math.ceil(total / pageSize));
      if (state.pagination.page > totalPages) state.pagination.page = totalPages;

      const startIdx = (state.pagination.page - 1) * pageSize;
      const endIdx = Math.min(startIdx + pageSize, total);
      const pageRecords = state.filteredRecords.slice(startIdx, endIdx);

      document.getElementById('pagination-info').textContent = total === 0
        ? 'Mostrando 0 de 0 registros'
        : `Mostrando ${startIdx + 1} a ${endIdx} de ${total} registros`;
      document.getElementById('page-indicator').textContent = `Página ${state.pagination.page} de ${totalPages}`;
      document.getElementById('btn-prev-page').disabled = state.pagination.page <= 1;
      document.getElementById('btn-next-page').disabled = state.pagination.page >= totalPages;

      if (pageRecords.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="8" class="py-12 px-4 text-center text-black/75">
              <div class="flex flex-col items-center justify-center">
                <i data-lucide="search-x" class="w-8 h-8 text-[#15428B] mb-2"></i>
                <p class="font-bold text-black">No se encontraron Acciones Centralizadas</p>
                <p class="text-xs mt-1 text-black/70">Intente ajustar los filtros o seleccione otro Ejercicio / Periodo.</p>
              </div>
            </td>
          </tr>
        `;
        lucide.createIcons({ root: tbody });
        return;
      }

      tbody.innerHTML = pageRecords.map((r, idx) => {
        const isCargado = r['Estatus de Carga(Formas 2 y 3)'] === 'CARGADO';
        const f2Pct = r['Porcentaje de Carga de Forma 2'];
        const f3Pct = r['Porcentaje de Carga de Forma 3'];

        const formaPills = [
          { label: 'F1', val: r['Validación de Forma 1'] },
          { label: 'F2', val: r['Validación de Forma 2'] },
          { label: 'F3', val: r['Validación de Forma 3'] },
          { label: 'F4', val: r['Validación de Forma 4'] },
          { label: 'F5', val: r['Validación de Forma 5'] }
        ].map(fp => {
          const ok = fp.val === 'CARGADO';
          return `<span title="${fp.label}: ${escapeHtml(fp.val)}" class="inline-flex items-center justify-center w-6 h-5 rounded text-[10px] font-bold ${ok ? 'bg-emerald-100 text-black border border-emerald-400' : 'bg-[#EDF4FD] text-black/65 border border-[#99BBE8]'}">${fp.label}</span>`;
        }).join('');

        return `
          <tr data-record-idx="${startIdx + idx}" class="table-row-item hover:bg-[#DDECFE]/75 transition cursor-pointer group">
            <td class="py-3 px-4 max-w-[280px]">
              <p class="font-semibold text-black group-hover:text-[#15428B] transition line-clamp-2 text-xs leading-snug">
                ${escapeHtml(r['Unidad Ejecutora'])}
              </p>
              <p class="text-[11px] text-black/65 mt-0.5 truncate">${escapeHtml(r['Ambito'])} • ${escapeHtml(r['Periodo'])}</p>
            </td>
            <td class="py-3 px-3 whitespace-nowrap">
              <span class="font-mono text-xs font-semibold text-black bg-[#EDF4FD] px-2 py-1 rounded-md border border-[#99BBE8]">
                ${escapeHtml(r['Accion Centralizada'])}
              </span>
            </td>
            <td class="py-3 px-3 max-w-[210px]">
              <p class="text-xs text-black line-clamp-2 leading-snug">${escapeHtml(r['Area Estrategica'])}</p>
            </td>
            <td class="py-3 px-3 whitespace-nowrap">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border ${r['Tipo'] === 'ORGANOS' ? 'bg-[#DDECFE] text-black border-[#99BBE8]' : 'bg-[#EDF4FD] text-black border-[#8DB2E3]'}">
                ${escapeHtml(r['Tipo'])}
              </span>
              <span class="block text-[11px] text-black/70 mt-0.5">Sector ${escapeHtml(r['Sector'])}</span>
            </td>
            <td class="py-3 px-3 text-center whitespace-nowrap">
              <div class="text-xs font-bold ${f2Pct === 100 ? 'text-emerald-700' : 'text-rose-700'}">
                ${r['Actividades Cargadas de Forma 2']}/${r['Total Actividades Forma 2']}
              </div>
              <div class="text-[10px] font-semibold text-black/70">${f2Pct}%</div>
            </td>
            <td class="py-3 px-3 text-center whitespace-nowrap">
              <div class="text-xs font-bold ${f3Pct === 100 ? 'text-emerald-700' : 'text-rose-700'}">
                ${r['Actividades Cargadas de Forma 3']}/${r['Total Actividades Forma 3']}
              </div>
              <div class="text-[10px] font-semibold text-black/70">${f3Pct}%</div>
            </td>
            <td class="py-3 px-3 text-center whitespace-nowrap">
              <div class="inline-flex items-center gap-1">${formaPills}</div>
            </td>
            <td class="py-3 px-4 text-right whitespace-nowrap">
              ${isCargado
                ? `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>CARGADO
                  </span>`
                : `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-ping"></span>PENDIENTE
                  </span>`
              }
            </td>
          </tr>
        `;
      }).join('');

      tbody.querySelectorAll('.table-row-item').forEach(tr => {
        tr.addEventListener('click', () => {
          const recIdx = Number(tr.getAttribute('data-record-idx'));
          const record = state.filteredRecords[recIdx];
          if (record) openDetailModal(record);
        });
      });
    }

    function openDetailModal(record) {
      const modal = document.getElementById('detail-modal');
      const isCargado = record['Estatus de Carga(Formas 2 y 3)'] === 'CARGADO';

      document.getElementById('modal-ac-code').textContent = record['Accion Centralizada'];
      const statusBadge = document.getElementById('modal-status-badge');
      statusBadge.textContent = record['Estatus de Carga(Formas 2 y 3)'];
      statusBadge.className = `px-2.5 py-0.5 rounded-full text-xs font-bold ${isCargado ? 'bg-emerald-100 text-black border border-emerald-400' : 'bg-rose-100 text-black border border-rose-400'}`;

      document.getElementById('modal-title').textContent = record['Unidad Ejecutora'];
      document.getElementById('modal-subtitle').textContent = `Ejercicio ${record['Ejercicio']} • ${record['Periodo']} • Porcentaje Matriz: ${record['Porcentaje de Carga Matriz(Formas 2 y 3)']}%`;

      const formasStatus = [1, 2, 3, 4, 5].map(num => {
        const st = record[`Validación de Forma ${num}`];
        const ok = st === 'CARGADO';
        return `
          <div class="p-3 rounded-xl border ${ok ? 'bg-emerald-50/70 border-emerald-300' : 'bg-amber-50/70 border-amber-300'} text-center">
            <p class="text-[11px] font-bold text-black">Forma ${num}</p>
            <span class="mt-1 inline-block px-2 py-0.5 rounded-md text-[11px] font-extrabold ${ok ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white'}">
              ${escapeHtml(st)}
            </span>
          </div>
        `;
      }).join('');

      const allFieldsList = COLUMNAS_MATRIZ.map(col => `
        <div class="flex items-start justify-between gap-4 py-2 border-b border-[#DFE8F6] text-xs">
          <span class="font-medium text-black/75">${escapeHtml(col)}</span>
          <span class="font-bold text-black text-right">${record[col] !== undefined && record[col] !== null && record[col] !== '' ? escapeHtml(record[col]) : '—'}</span>
        </div>
      `).join('');

      document.getElementById('modal-body').innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="p-4 rounded-xl bg-[#EDF4FD] border border-[#99BBE8]">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold uppercase text-black">Forma 2 (Actividades)</span>
              <span class="text-sm font-extrabold ${record['Porcentaje de Carga de Forma 2'] === 100 ? 'text-emerald-700' : 'text-rose-700'}">${record['Porcentaje de Carga de Forma 2']}%</span>
            </div>
            <div class="mt-2 grid grid-cols-3 gap-2 text-center">
              <div class="bg-white p-2 rounded-lg border border-[#99BBE8]">
                <span class="block text-[10px] font-semibold text-black/70">Total</span>
                <span class="text-sm font-bold text-black">${record['Total Actividades Forma 2']}</span>
              </div>
              <div class="bg-white p-2 rounded-lg border border-[#99BBE8]">
                <span class="block text-[10px] font-semibold text-emerald-700">Cargadas</span>
                <span class="text-sm font-bold text-emerald-700">${record['Actividades Cargadas de Forma 2']}</span>
              </div>
              <div class="bg-white p-2 rounded-lg border border-[#99BBE8]">
                <span class="block text-[10px] font-semibold text-rose-700">Por Cargar</span>
                <span class="text-sm font-bold text-rose-700">${record['Actividades x Cargar de Forma 2']}</span>
              </div>
            </div>
          </div>

          <div class="p-4 rounded-xl bg-[#EDF4FD] border border-[#99BBE8]">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold uppercase text-black">Forma 3 (Actividades)</span>
              <span class="text-sm font-extrabold ${record['Porcentaje de Carga de Forma 3'] === 100 ? 'text-emerald-700' : 'text-rose-700'}">${record['Porcentaje de Carga de Forma 3']}%</span>
            </div>
            <div class="mt-2 grid grid-cols-3 gap-2 text-center">
              <div class="bg-white p-2 rounded-lg border border-[#99BBE8]">
                <span class="block text-[10px] font-semibold text-black/70">Total</span>
                <span class="text-sm font-bold text-black">${record['Total Actividades Forma 3']}</span>
              </div>
              <div class="bg-white p-2 rounded-lg border border-[#99BBE8]">
                <span class="block text-[10px] font-semibold text-emerald-700">Cargadas</span>
                <span class="text-sm font-bold text-emerald-700">${record['Actividades Cargadas de Forma 3']}</span>
              </div>
              <div class="bg-white p-2 rounded-lg border border-[#99BBE8]">
                <span class="block text-[10px] font-semibold text-rose-700">Por Cargar</span>
                <span class="text-sm font-bold text-rose-700">${record['Actividades x Cargar de Forma 3']}</span>
              </div>
            </div>
          </div>
        </div>

        <div>
          <h4 class="text-xs font-bold uppercase tracking-wider text-black mb-2.5">Estatus de Validación por Forma (1 a 5)</h4>
          <div class="grid grid-cols-5 gap-2">
            ${formasStatus}
          </div>
        </div>

        <div>
          <h4 class="text-xs font-bold uppercase tracking-wider text-black mb-2">Ficha Completa de Matriz (23 Campos)</h4>
          <div class="bg-white rounded-xl border border-[#99BBE8] px-4 py-1">
            ${allFieldsList}
          </div>
        </div>
      `;

      const filterBtn = document.getElementById('btn-filter-this-ue');
      filterBtn.onclick = () => {
        const ueName = record['Unidad Ejecutora'];
        document.getElementById('filter-unidad-input').value = ueName;
        state.filters.unidad = ueName;
        document.getElementById('clear-unidad-btn').classList.remove('hidden');
        state.pagination.page = 1;
        closeDetailModal();
        applyFiltersAndRender();
      };

      modal.classList.remove('hidden');
    }

    function closeDetailModal() {
      document.getElementById('detail-modal').classList.add('hidden');
    }

    function updateDatasetHeaderInfo(sourceLabel = 'Base de Datos en vivo') {
      const totalAC = state.records.length;
      const totalUE = new Set(state.records.map(r => r['Unidad Ejecutora'])).size;
      const ejercicio = state.ejercicioActual || (state.records[0]?.['Ejercicio']) || CONFIG_BD.ejercicioInicial;
      const periodo = state.periodoActual || (state.records[0]?.['Periodo']) || 'Todos los Periodos';

      document.getElementById('badge-periodo').textContent = `Ejercicio ${ejercicio} • ${periodo}`;
      document.getElementById('dataset-stats-text').textContent = `${totalAC} Acciones Centralizadas / ${totalUE} Unidades Ejecutoras (${sourceLabel})`;
    }

    function exportFilteredCSV() {
      if (state.filteredRecords.length === 0) {
        showToast('No hay registros filtrados para exportar.', 'error');
        return;
      }

      const cols = COLUMNAS_MATRIZ;
      const escapeCSV = (val) => {
        const s = String(val ?? '');
        if (s.includes(';') || s.includes('"') || s.includes('\n')) {
          return `"${s.replace(/"/g, '""')}"`;
        }
        return s;
      };

      const csvLines = [
        cols.map(escapeCSV).join(';'),
        ...state.filteredRecords.map(r => cols.map(c => escapeCSV(r[c])).join(';'))
      ];

      const blob = new Blob(['\uFEFF' + csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `Monitoreo_Matriz_Seguimiento_${state.ejercicioActual}_Filtrado_${state.filteredRecords.length}reg.csv`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);

      showToast(`Exportados ${state.filteredRecords.length} registros a CSV.`, 'success');
    }

    function resetAllFilters(rerender = true) {
      state.filters = {
        status: 'ALL',
        area: '',
        ambito: '',
        tipo: '',
        sector: '',
        unidad: '',
        f1: '',
        f2: '',
        f3: '',
        f4: '',
        f5: '',
        tableSearch: ''
      };
      state.pagination.page = 1;

      document.getElementById('filter-area').value = '';
      document.getElementById('filter-ambito').value = '';
      document.getElementById('filter-tipo').value = '';
      document.getElementById('filter-sector').value = '';
      document.getElementById('filter-unidad-input').value = '';
      document.getElementById('clear-unidad-btn').classList.add('hidden');
      document.getElementById('filter-f1').value = '';
      document.getElementById('filter-f2').value = '';
      document.getElementById('filter-f3').value = '';
      document.getElementById('filter-f4').value = '';
      document.getElementById('filter-f5').value = '';
      document.getElementById('table-search-input').value = '';

      updateStatusPillsUI('ALL');

      if (rerender) {
        populateFilterOptions();
        applyFiltersAndRender();
        showToast('Todos los filtros han sido restablecidos.', 'info');
      }
    }

    function updateStatusPillsUI(activeStatus) {
      document.querySelectorAll('.status-pill').forEach(btn => {
        const st = btn.getAttribute('data-status-pill');
        if (st === activeStatus) {
          btn.classList.remove('bg-white', 'border-[#99BBE8]', 'hover:bg-[#DDECFE]', 'font-semibold');
          btn.classList.add('bg-[#99BBE8]', 'text-black', 'border-[#6D95E0]', 'font-bold', 'shadow-xs');
        } else {
          btn.classList.remove('bg-[#99BBE8]', 'border-[#6D95E0]', 'font-bold', 'shadow-xs');
          btn.classList.add('bg-white', 'text-black', 'border', 'border-[#99BBE8]', 'hover:bg-[#DDECFE]', 'font-semibold');
        }
      });
    }

    function bindEvents() {
      // Cambio de Ejercicio -> actualiza lapsos y recarga BD
      document.getElementById('db-ejercicio').addEventListener('change', (e) => {
        populateLapsosForEjercicio(Number(e.target.value));
        cargarDatosDesdeBD(true);
      });

      // Cambio de Periodo -> recarga BD
      document.getElementById('db-lapso').addEventListener('change', () => {
        cargarDatosDesdeBD(true);
      });

      // Botón Consultar BD
      document.getElementById('btn-consultar-bd').addEventListener('click', () => {
        cargarDatosDesdeBD(true);
      });

      // Exportar CSV y Limpiar Filtros
      document.getElementById('btn-export-csv').addEventListener('click', exportFilteredCSV);
      document.getElementById('btn-reset-filters').addEventListener('click', () => resetAllFilters(true));

      // Píldoras de estatus
      document.querySelectorAll('.status-pill').forEach(btn => {
        btn.addEventListener('click', () => {
          const st = btn.getAttribute('data-status-pill');
          state.filters.status = st;
          state.pagination.page = 1;
          updateStatusPillsUI(st);
          applyFiltersAndRender();
        });
      });

      // Selectores desplegables
      const selectBindings = [
        ['filter-area', 'area'],
        ['filter-ambito', 'ambito'],
        ['filter-tipo', 'tipo'],
        ['filter-sector', 'sector'],
        ['filter-f1', 'f1'],
        ['filter-f2', 'f2'],
        ['filter-f3', 'f3'],
        ['filter-f4', 'f4'],
        ['filter-f5', 'f5']
      ];
      selectBindings.forEach(([elId, filterKey]) => {
        document.getElementById(elId).addEventListener('change', (e) => {
          state.filters[filterKey] = e.target.value;
          state.pagination.page = 1;
          applyFiltersAndRender();
        });
      });

      // Buscador Unidad Ejecutora
      const ueInput = document.getElementById('filter-unidad-input');
      const clearUeBtn = document.getElementById('clear-unidad-btn');
      ueInput.addEventListener('input', (e) => {
        state.filters.unidad = e.target.value.trim();
        state.pagination.page = 1;
        if (state.filters.unidad) clearUeBtn.classList.remove('hidden');
        else clearUeBtn.classList.add('hidden');
        applyFiltersAndRender();
      });
      clearUeBtn.addEventListener('click', () => {
        ueInput.value = '';
        state.filters.unidad = '';
        clearUeBtn.classList.add('hidden');
        state.pagination.page = 1;
        applyFiltersAndRender();
      });

      // Buscador rápido en tabla
      document.getElementById('table-search-input').addEventListener('input', (e) => {
        state.filters.tableSearch = e.target.value.trim();
        state.pagination.page = 1;
        applyFiltersAndRender();
      });

      // Paginación y ordenamiento
      document.getElementById('page-size-select').addEventListener('change', (e) => {
        state.pagination.pageSize = Number(e.target.value);
        state.pagination.page = 1;
        renderTable();
      });
      document.getElementById('btn-prev-page').addEventListener('click', () => {
        if (state.pagination.page > 1) {
          state.pagination.page--;
          renderTable();
        }
      });
      document.getElementById('btn-next-page').addEventListener('click', () => {
        const totalPages = Math.ceil(state.filteredRecords.length / state.pagination.pageSize);
        if (state.pagination.page < totalPages) {
          state.pagination.page++;
          renderTable();
        }
      });

      document.querySelectorAll('th[data-sort]').forEach(th => {
        th.addEventListener('click', () => {
          const col = th.getAttribute('data-sort');
          if (state.sort.col === col) {
            state.sort.dir = state.sort.dir === 'asc' ? 'desc' : 'asc';
          } else {
            state.sort.col = col;
            state.sort.dir = 'asc';
          }
          applyFiltersAndRender();
        });
      });

      // Toggle gráfico Tipo vs Ámbito
      const btnTipo = document.getElementById('toggle-dist-tipo');
      const btnAmbito = document.getElementById('toggle-dist-ambito');
      btnTipo.addEventListener('click', () => {
        state.distChartMode = 'tipo';
        btnTipo.className = 'px-2.5 py-1 rounded-md text-xs font-bold bg-[#C3DAF9] text-black shadow-xs transition cursor-pointer';
        btnAmbito.className = 'px-2.5 py-1 rounded-md text-xs font-semibold text-black/75 hover:bg-[#EDF4FD] transition cursor-pointer';
        renderDistChart(state.filteredRecords);
      });
      btnAmbito.addEventListener('click', () => {
        state.distChartMode = 'ambito';
        btnAmbito.className = 'px-2.5 py-1 rounded-md text-xs font-bold bg-[#C3DAF9] text-black shadow-xs transition cursor-pointer';
        btnTipo.className = 'px-2.5 py-1 rounded-md text-xs font-semibold text-black/75 hover:bg-[#EDF4FD] transition cursor-pointer';
        renderDistChart(state.filteredRecords);
      });

      // Cierre del Modal
      document.getElementById('btn-close-modal').addEventListener('click', closeDetailModal);
      document.getElementById('btn-close-modal-footer').addEventListener('click', closeDetailModal);
      document.getElementById('modal-backdrop').addEventListener('click', closeDetailModal);
    }

    window.addEventListener('DOMContentLoaded', () => {
      lucide.createIcons();
      initDbSelectors();
      bindEvents();
      cargarDatosDesdeBD(false);
    });
  </script>
</body>
</html>
