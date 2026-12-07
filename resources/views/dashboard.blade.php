<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SNC Pharma - Estadísticas de Venta</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #090714;
            color: #f3f4f6;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .glow-indigo {
            box-shadow: 0 0 20px 0 rgba(99, 102, 241, 0.15);
        }
        .client-header:hover {
            background: rgba(255, 255, 255, 0.04);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <!-- Background glow -->
    <div class="absolute top-0 right-0 w-[500px] h-[500px] rounded-full bg-indigo-500/5 blur-[120px] pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[500px] h-[500px] rounded-full bg-purple-500/5 blur-[120px] pointer-events-none"></div>

    <!-- Floating Exit Fullscreen Button (hidden by default) -->
    <button id="exit-fullscreen-btn" onclick="toggleFullscreen()" 
        class="fixed top-4 right-4 z-[100] hidden px-4 py-2 bg-red-600 hover:bg-red-500 text-white text-sm font-semibold rounded-xl shadow-lg transition-all flex items-center space-x-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
        <span>Salir de Pantalla Completa</span>
    </button>

    @include('layouts.sidebar')

    <div id="main-wrapper" class="lg:pl-64 flex flex-col min-h-screen">
        @include('layouts.topbar', ['title' => 'Estadísticas de Venta', 'subtitle' => $selectedMonthLabel ?? 'Panel de control'])


    <!-- Main Content Area -->
    <main class="flex-grow max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 relative z-10">
        
        <!-- Messages Section -->
        @if (session('success'))
            <div class="mb-8 p-4 rounded-2xl bg-green-500/10 border border-green-500/20 text-green-200 text-sm flex items-start space-x-3">
                <svg class="w-5 h-5 shrink-0 mt-0.5 text-green-450" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-8 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-200 text-sm flex items-start space-x-3">
                <svg class="w-5 h-5 shrink-0 mt-0.5 text-red-450" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div class="flex-1">
                    <strong class="block font-semibold">Ocurrió un error al importar:</strong>
                    <ul class="list-disc list-inside mt-1 text-xs text-red-300 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- If No Data is Available -->
        @if (!$hasData && !$selectedMonthVal && !$selectedYearOnly && !$selectedClient && !$selectedClass && empty($selectedProducts))
            <div class="glass-card rounded-3xl p-8 sm:p-16 text-center max-w-2xl mx-auto my-12 shadow-2xl relative overflow-hidden">
                <div class="absolute -top-24 -left-24 w-48 h-48 rounded-full bg-purple-600/10 blur-[60px]"></div>
                <div class="absolute -bottom-24 -right-24 w-48 h-48 rounded-full bg-indigo-600/10 blur-[60px]"></div>
                
                <svg class="w-20 h-20 text-purple-400/80 mx-auto mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">No hay datos de ventas importados</h2>
                <p class="text-gray-400 text-sm mt-3 max-w-md mx-auto leading-relaxed">
                    Sube el reporte de ventas por cliente de SNC Pharma (en formato Excel .xlsx/.xls, CSV o archivo de texto .txt) para analizar la facturación, los clientes y las líneas comerciales.
                </p>
                
                <button onclick="toggleModal('import-modal')" 
                    class="mt-8 px-6 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white text-sm font-semibold rounded-2xl transition-all shadow-lg shadow-purple-600/20 inline-flex items-center space-x-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Importar Primer Reporte</span>
                </button>
            </div>
        @else
            <!-- Header Filter Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-3xl font-extrabold text-white tracking-tight">Estadísticas de Venta</h1>
                    <p class="text-gray-400 text-sm mt-1">Análisis del mes: <span class="text-purple-400 font-semibold">{{ $selectedMonthLabel }}</span></p>
                </div>
                
                <!-- Filters Form -->
                <form id="filter-form" action="{{ route('dashboard') }}" method="GET" class="w-full sm:w-auto">
                    <input type="hidden" name="compare_year" value="{{ $yearComparison['year_b'] ?? '' }}">
                    <input type="hidden" name="compare_year_c" value="{{ $yearComparison['year_c'] ?? '' }}">
                    <input type="hidden" name="compare_product" value="{{ request('compare_product', '') }}">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <!-- Units/Sales Toggle -->
                        <div class="relative">
                            <label for="view-type" class="sr-only">Tipo de Vista</label>
                            <select id="view-type" name="view_type" onchange="document.getElementById('filter-form').submit();"
                                style="background-color: #0c0a18; color: #fff;"
                                class="w-full sm:w-40 bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 cursor-pointer transition-all">
                                <option value="units" {{ !request('view_type') || request('view_type') === 'units' ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">Unidades</option>
                                <option value="sales" {{ request('view_type') === 'sales' ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">Ventas ($)</option>
                            </select>
                        </div>

                        <!-- Month/Year Filter -->
                        <div class="flex gap-2">
                            <label for="filter-month" class="sr-only">Mes</label>
                            <select id="filter-month" name="filter_month"
                                style="background-color: #0c0a18; color: #fff;"
                                class="w-full sm:w-40 bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 cursor-pointer transition-all">
                                <option value="" style="background-color: #0c0a18; color: #fff;">Todos los meses</option>
                                @foreach (['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'] as $i => $monthName)
                                    <option value="{{ $i + 1 }}" {{ (int) ($filterMonth ?? 0) === $i + 1 ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">{{ $monthName }}</option>
                                @endforeach
                            </select>
                            <label for="filter-year" class="sr-only">Año</label>
                            <input type="number" id="filter-year" name="filter_year" min="1990" max="2100" placeholder="Año"
                                value="{{ $filterYear ?? '' }}"
                                class="w-full sm:w-28 bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-4 py-3 text-white text-sm placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/40 transition-all">
                        </div>

                        <!-- Class Filter -->
                        <div class="relative">
                            <label for="class-select" class="sr-only">Seleccionar Clase</label>
                            <select id="class-select" name="class" onchange="document.getElementById('filter-form').submit();"
                                style="background-color: #0c0a18; color: #fff;"
                                class="w-full sm:w-48 bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 cursor-pointer transition-all">
                                <option value="" style="background-color: #0c0a18; color: #fff;">Todas las clases</option>
                                @foreach ($classesList as $class)
                                    <option value="{{ $class }}" {{ $class === $selectedClass ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">
                                        {{ $class }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <!-- Client Filter -->
                        <div class="relative">
                            <label for="client-select" class="sr-only">Seleccionar Cliente</label>
                            <select id="client-select" name="client" onchange="document.getElementById('filter-form').submit();"
                                style="background-color: #0c0a18; color: #fff;"
                                class="w-full sm:w-56 bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 cursor-pointer transition-all">
                                <option value="" style="background-color: #0c0a18; color: #fff;">Todos los clientes</option>
                                @foreach ($clientsList as $client)
                                    <option value="{{ $client['code'] }}" {{ $client['code'] === $selectedClient ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">
                                        {{ $client['name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <!-- Product Filter (selección múltiple) -->
                        <div class="relative" id="product-filter-wrap">
                            <label for="product-toggle" class="sr-only">Seleccionar Productos</label>
                            <button type="button" id="product-toggle" onclick="toggleProductDropdown(event)"
                                class="w-full sm:w-56 bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 transition-all flex items-center justify-between gap-2 cursor-pointer">
                                <span id="product-filter-label" class="truncate text-left {{ count($selectedProducts ?? []) ? 'text-purple-300 font-semibold' : 'text-gray-400' }}">
                                    {{ count($selectedProducts ?? []) ? count($selectedProducts) . ' producto' . (count($selectedProducts) > 1 ? 's' : '') : 'Todos los productos' }}
                                </span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div id="product-dropdown" class="hidden absolute right-0 top-full mt-2 w-80 max-w-[92vw] bg-[#0c0a18] border border-white/10 rounded-xl shadow-2xl z-40">
                                <div class="p-2 border-b border-white/5">
                                    <input type="text" id="product-search" placeholder="Buscar producto..." oninput="filterProductOptions()"
                                        class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-xs text-white placeholder-gray-500 focus:outline-none focus:ring-1 focus:ring-purple-500/40">
                                </div>
                                <div class="max-h-64 overflow-y-auto p-1.5" id="product-options">
                                    @foreach ($productsList as $prod)
                                        <label class="product-option flex items-start gap-2 px-2 py-1.5 rounded-lg hover:bg-white/5 cursor-pointer">
                                            <input type="checkbox" name="product[]" value="{{ implode(',', $prod->codes ?? [$prod->product_code]) }}"
                                                {{ in_array(implode(',', $prod->codes ?? [$prod->product_code]), $selectedProducts ?? []) ? 'checked' : '' }}
                                                onchange="updateProductFilterLabel()"
                                                class="mt-0.5 w-3.5 h-3.5 rounded border-white/20 accent-purple-500 shrink-0 cursor-pointer">
                                            <span class="text-xs text-gray-200 leading-tight min-w-0">
                                                <span class="block truncate">{{ $prod->product_description ?: 'Sin descripción' }}</span>
                                                <span class="block text-[10px] text-gray-500 font-mono">{{ $prod->product_code }}{{ ($prod->variants ?? 1) > 1 ? ' · ' . $prod->variants . ' variantes' : '' }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        
                        <!-- Apply Filter Button -->
                        <button type="submit" class="px-6 py-3 bg-purple-600 hover:bg-purple-500 text-white text-sm font-semibold rounded-xl transition-all">
                            Filtrar
                        </button>
                        
                        <!-- Clear Filters Button -->
                        @if ($selectedClient || $selectedClass || !empty($selectedProducts))
                        <a href="{{ route('dashboard', array_filter(['filter_month' => $filterMonth, 'filter_year' => $filterYear])) }}" class="px-6 py-3 bg-white/5 hover:bg-white/10 text-white text-sm font-semibold rounded-xl transition-all text-center">
                            Limpiar
                        </a>
                        @endif
                    </div>
                </form>
            </div>

            @if (!$hasData)
                <div class="glass-card rounded-2xl p-10 text-center my-8">
                    <p class="text-gray-400 text-sm">No hay datos para el período o filtros seleccionados.</p>
                    <a href="{{ route('dashboard', ['month' => '']) }}" class="inline-block mt-4 text-xs font-semibold text-purple-400 hover:text-purple-300 transition-all">
                        Ver todos los meses
                    </a>
                </div>
            @else

            {{-- KPI Cards Grid - Hidden --}}
            {{-- <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
                <!-- Ventas Totales -->
                <div class="glass-card rounded-2xl p-6 glow-indigo relative overflow-hidden">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-purple-500/5 blur-2xl pointer-events-none"></div>
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-400">Total Ventas ($)</span>
                        <span class="p-1 bg-purple-500/10 text-purple-300 rounded text-[10px] font-semibold">Facturación</span>
                    </div>
                    <h3 class="text-2xl font-extrabold text-white tracking-tight">$ {{ number_format($kpis['total_sales'], 2, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-2">Monto neto facturado en el mes</p>
                </div>
                
                <!-- Costo Total -->
                <div class="glass-card rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-400">Costo Acumulado ($)</span>
                        <span class="p-1 bg-yellow-500/10 text-yellow-300 rounded text-[10px] font-semibold">Costo</span>
                    </div>
                    <h3 class="text-2xl font-extrabold text-white tracking-tight">$ {{ number_format($kpis['total_cost'], 2, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-2">Costo estimado de medicamentos vendidos</p>
                </div>

                <!-- Utilidad Total -->
                <div class="glass-card rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-400">Utilidad Operacional ($)</span>
                        <span class="p-1 bg-emerald-500/10 text-emerald-300 rounded text-[10px] font-semibold">Beneficio</span>
                    </div>
                    <h3 class="text-2xl font-extrabold text-white tracking-tight">$ {{ number_format($kpis['total_utility'], 2, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-2">Ganancia neta calculada en el mes</p>
                </div>

                <!-- Margen de Utilidad -->
                <div class="glass-card rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-400">Margen Promedio</span>
                        <span class="p-1 bg-blue-500/10 text-blue-300 rounded text-[10px] font-semibold">Porcentaje</span>
                    </div>
                    <h3 class="text-2xl font-extrabold text-white tracking-tight">{{ number_format($kpis['utility_margin'], 2, ',', '.') }}%</h3>
                    <p class="text-xs text-gray-500 mt-2">Margen comercial de utilidad del mes</p>
                </div>
            </div> --}}

            <!-- Charts Section -->
            <div id="charts-container" class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Trend line chart -->
                <div class="glass-card rounded-2xl p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-white">Evolución de Ventas Mensual</h3>
                        <span class="text-xs text-gray-400">Histórico de importaciones</span>
                    </div>
                    <div class="h-96 w-full relative">
                        <canvas id="salesTrendChart"></canvas>
                    </div>
                </div>

                <!-- Category distribution doughnut chart -->
                <div class="glass-card rounded-2xl p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-white">Ventas por Clase de Cliente</h3>
                        <span class="text-xs text-gray-400">Participación</span>
                    </div>
                    <div class="h-96 w-full relative flex items-center justify-center">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Additional Charts Row -->
            <div id="additional-charts-container" class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Top Products Bar Chart -->
                <div class="glass-card rounded-2xl p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-white">Top 15 Productos por Ventas</h3>
                        <div class="flex items-center space-x-3">
                            <span class="text-xs text-gray-400">Mejores vendidos del mes</span>
                            <a href="{{ route('sales.export-products', request()->query()) }}"
                                class="text-xs font-semibold px-2.5 py-1.5 bg-emerald-600/20 hover:bg-emerald-600/40 text-emerald-300 rounded-lg transition-all flex items-center space-x-1 border border-emerald-500/30"
                                title="Descargar todos los productos en Excel">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Excel</span>
                            </a>
                            <button type="button" onclick="openProductsFullModal()"
                                class="text-xs font-semibold px-2.5 py-1.5 bg-purple-600/20 hover:bg-purple-600/40 text-purple-300 rounded-lg transition-all flex items-center space-x-1 border border-purple-500/30"
                                title="Ver todos los productos en pantalla completa">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                                </svg>
                                <span>Pantalla completa</span>
                            </button>
                        </div>
                    </div>
                    <div class="h-96 w-full relative">
                        <canvas id="productsBarChart"></canvas>
                    </div>
                </div>

                <!-- Top Clients Bar Chart -->
                <div class="glass-card rounded-2xl p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-bold text-white">Top 15 Clientes por Ventas</h3>
                        <span class="text-xs text-gray-400">Mayores compradores del mes</span>
                    </div>
                    <div class="h-96 w-full relative">
                        <canvas id="clientsBarChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Products Fullscreen Modal -->
            <div id="products-full-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
                <div onclick="toggleModal('products-full-modal')" class="fixed inset-0 bg-[#070510]/90 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
                <div class="relative h-full w-full p-4 sm:p-8 flex flex-col">
                    <div class="glass-card rounded-2xl flex-1 flex flex-col overflow-hidden min-h-0">
                        <div class="flex items-center justify-between px-6 py-4 border-b border-white/5 shrink-0">
                            <div>
                                <h3 class="text-lg font-bold text-white">Todos los Productos por Ventas</h3>
                                <p class="text-xs text-gray-400 mt-0.5" id="products-full-count"></p>
                            </div>
                            <button onclick="toggleModal('products-full-modal')" class="text-gray-400 hover:text-white transition-colors" title="Cerrar">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <div class="flex-1 min-h-0 overflow-y-auto p-6">
                            <div id="products-full-list" class="space-y-1.5"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Costo Promedio Scatter Chart -->
            <div id="avg-cost-chart-container" class="glass-card rounded-2xl p-6 mb-8">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-white">Precio Promedio por Producto</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Ventas ($) vs Cantidad vendida — cada punto es un producto</p>
                    </div>
                    <span class="text-xs text-gray-400">Línea = promedio general</span>
                </div>
                <div class="h-[480px] w-full relative">
                    <canvas id="avgCostChart"></canvas>
                </div>
            </div>

            <!-- Year-over-Year Comparison -->
            @if ($yearComparison)
            <div id="year-compare-container" class="glass-card rounded-2xl p-6 mb-8">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-white">Comparación Anual</h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Enero a Diciembre — {{ collect($yearComparison['years'])->pluck('year')->implode(' vs ') }}
                            @if ($yearComparison['product'])
                                · Producto: <span class="text-purple-300 font-semibold">{{ $yearComparison['product_label'] ?? $yearComparison['product'] }}</span>
                            @endif
                        </p>
                    </div>
                    <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="filter_month" value="{{ $filterMonth ?? '' }}">
                        <input type="hidden" name="filter_year" value="{{ $filterYear ?? '' }}">
                        <input type="hidden" name="view_type" value="{{ $viewType }}">
                        @if ($selectedClient)
                            <input type="hidden" name="client" value="{{ $selectedClient }}">
                        @endif
                        @if ($selectedClass)
                            <input type="hidden" name="class" value="{{ $selectedClass }}">
                        @endif
                        @foreach ($selectedProducts ?? [] as $selProd)
                            <input type="hidden" name="product[]" value="{{ $selProd }}">
                        @endforeach
                        <label for="compare-year" class="text-xs text-gray-400 font-semibold">Comparar con:</label>
                        <select id="compare-year" name="compare_year" onchange="this.form.submit()"
                            style="background-color: #0c0a18; color: #fff;"
                            class="bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 cursor-pointer transition-all">
                            @foreach ($availableYears as $y)
                                @if ($y !== $yearComparison['year_a'])
                                    <option value="{{ $y }}" {{ $y === $yearComparison['year_b'] ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">{{ $y }}</option>
                                @endif
                            @endforeach
                            @if (! $availableYears->contains($yearComparison['year_b']))
                                <option value="{{ $yearComparison['year_b'] }}" selected style="background-color: #0c0a18; color: #fff;">{{ $yearComparison['year_b'] }}</option>
                            @endif
                        </select>
                        <label for="compare-year-c" class="text-xs text-gray-400 font-semibold">y:</label>
                        <select id="compare-year-c" name="compare_year_c" onchange="this.form.submit()"
                            style="background-color: #0c0a18; color: #fff;"
                            class="bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 cursor-pointer transition-all">
                            <option value="" style="background-color: #0c0a18; color: #fff;">— Ninguno —</option>
                            @foreach ($availableYears as $y)
                                @if ($y !== $yearComparison['year_a'] && $y !== $yearComparison['year_b'])
                                    <option value="{{ $y }}" {{ $y === $yearComparison['year_c'] ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">{{ $y }}</option>
                                @endif
                            @endforeach
                        </select>
                        <select name="compare_product" onchange="this.form.submit()"
                            style="background-color: #0c0a18; color: #fff;"
                            class="max-w-[220px] bg-white/5 border border-white/15 hover:border-white/20 rounded-xl px-3 py-2 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 cursor-pointer transition-all">
                            <option value="" style="background-color: #0c0a18; color: #fff;">Todos los productos</option>
                            @foreach ($productsList as $prod)
                                @php $prodCodes = implode(',', $prod->codes ?? [$prod->product_code]); @endphp
                                <option value="{{ $prodCodes }}" {{ request('compare_product', '') === $prodCodes ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">
                                    {{ \Illuminate\Support\Str::limit($prod->product_description, 40) }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-3 py-2 bg-purple-600 hover:bg-purple-500 text-white text-xs font-semibold rounded-xl transition-all">Aplicar</button>
                        @if (request('compare_product'))
                            <a href="{{ route('dashboard', array_merge(request()->except('compare_product'), [])) }}" class="text-xs text-gray-400 hover:text-white underline">Quitar producto</a>
                        @endif
                    </form>
                </div>

                @php $cmpYears = $yearComparison['years']; $cmpBase = $cmpYears[0]; @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                    <div class="bg-white/[0.03] border border-white/5 rounded-xl p-4">
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Unidades del año {{ $cmpBase['year'] }}</span>
                        <span class="text-lg font-extrabold text-white block">{{ number_format($cmpBase['total_units'], 0, ',', '.') }}</span>
                        <div class="mt-1.5 space-y-0.5">
                            @foreach (array_slice($cmpYears, 1) as $cy)
                                <div class="flex items-baseline gap-2 flex-wrap text-xs">
                                    <span class="text-gray-500">vs {{ number_format($cy['total_units'], 0, ',', '.') }} en {{ $cy['year'] }}</span>
                                    @if ($cy['delta_units'] !== null)
                                        <span class="font-bold {{ $cy['delta_units'] >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
                                            {{ $cy['delta_units'] >= 0 ? '+' : '' }}{{ number_format($cy['delta_units'], 1, ',', '.') }}%
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="bg-white/[0.03] border border-white/5 rounded-xl p-4">
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Ventas del año {{ $cmpBase['year'] }} ($)</span>
                        <span class="text-lg font-extrabold text-white block">$ {{ number_format($cmpBase['total_sales'], 2, ',', '.') }}</span>
                        <div class="mt-1.5 space-y-0.5">
                            @foreach (array_slice($cmpYears, 1) as $cy)
                                <div class="flex items-baseline gap-2 flex-wrap text-xs">
                                    <span class="text-gray-500">vs $ {{ number_format($cy['total_sales'], 2, ',', '.') }} en {{ $cy['year'] }}</span>
                                    @if ($cy['delta_sales'] !== null)
                                        <span class="font-bold {{ $cy['delta_sales'] >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
                                            {{ $cy['delta_sales'] >= 0 ? '+' : '' }}{{ number_format($cy['delta_sales'], 1, ',', '.') }}%
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="h-96 w-full relative">
                    <canvas id="yearCompareChart"></canvas>
                </div>
            </div>
            @endif

            <!-- Search and Clients Section -->
            <div class="mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <h3 class="text-xl font-bold text-white">Desglose de Ventas por Cliente</h3>
                
                <!-- Simple client search input -->
                <div class="relative w-full sm:w-72">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 pointer-events-none">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text" id="search-input" onkeyup="filterClients()" 
                        class="w-full pl-9 pr-4 py-2.5 bg-white/5 border border-white/10 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500/40 text-sm"
                        placeholder="Buscar cliente...">
                </div>
            </div>

            <!-- Clients Accordion List -->
            <div class="space-y-4" id="clients-container">
                @foreach ($salesByClient as $client)
                    <div class="client-card glass-card rounded-2xl overflow-hidden transition-all duration-300" data-name="{{ strtolower($client['name']) }}">
                        <!-- Accordion Trigger Header -->
                        <div onclick="toggleClientDetails('{{ $client['code'] }}')"
                            class="client-header flex flex-col sm:flex-row sm:items-center justify-between p-5 cursor-pointer select-none transition-all duration-200 gap-3">
                            <div class="flex items-start space-x-3.5">
                                <div class="w-10 h-10 rounded-xl bg-purple-500/10 border border-purple-500/20 flex items-center justify-center text-purple-300 text-sm font-bold shrink-0">
                                    {{ substr($client['name'], 0, 2) }}
                                </div>
                                <div>
                                    <h4 class="text-white font-bold text-base leading-snug">{{ $client['name'] }}</h4>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-400 mt-0.5">
                                        <span>Cod: <strong class="text-gray-300">{{ $client['code'] }}</strong></span>
                                        <span class="w-1 h-1 rounded-full bg-white/10"></span>
                                        <span>Clase: <span class="px-2 py-0.5 bg-white/5 border border-white/10 text-purple-300 rounded-full font-semibold">{{ $client['class'] }}</span></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between sm:justify-end space-x-6">
                                <div class="text-left sm:text-right">
                                    <span class="text-xs text-gray-450 block uppercase tracking-wider font-semibold">{{ $viewType === 'units' ? 'Total Unidades' : 'Total Ventas' }}</span>
                                    @if ($viewType === 'units')
                                        <span class="text-base font-extrabold text-white block">{{ number_format($client['total_qty'], 0, ',', '.') }} unidades</span>
                                    @else
                                        <span class="text-base font-extrabold text-white block">$ {{ number_format($client['total_sales'], 2, ',', '.') }}</span>
                                        <span class="text-[10px] text-gray-400 block">{{ number_format($client['total_qty'], 0, ',', '.') }} unidades vendidas</span>
                                    @endif
                                </div>
                                <div id="icon-{{ $client['code'] }}" class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-gray-400 transition-transform duration-350 shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Accordion Content (Table of Products) -->
                        <div id="details-{{ $client['code'] }}" class="hidden border-t border-white/5 bg-black/10 overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-white/[0.01] text-[10px] font-bold uppercase tracking-wider text-purple-400 border-b border-white/5">
                                        <th class="px-6 py-3.5">Código Producto</th>
                                        <th class="px-6 py-3.5">Descripción</th>
                                        <th class="px-6 py-3.5 text-right">Cant. Vendida</th>
                                        @if ($viewType === 'sales')
                                        <th class="px-6 py-3.5 text-right">Ventas ($)</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5 text-xs text-gray-300">
                                    @foreach ($client['items'] as $item)
                                        <tr class="hover:bg-white/[0.02] transition-all">
                                            <td class="px-6 py-3 font-mono text-[11px] text-gray-400">{{ $item->product_code }}</td>
                                            <td class="px-6 py-3 text-white font-medium">{{ $item->product_description }}</td>
                                            <td class="px-6 py-3 text-right">{{ number_format($item->quantity, 0, ',', '.') }}</td>
                                            @if ($viewType === 'sales')
                                            <td class="px-6 py-3 text-right font-semibold text-white">$ {{ number_format($item->total_sales, 2, ',', '.') }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Summary Section -->
            <div class="glass-card rounded-2xl p-6 mt-8">
                <h3 class="text-sm font-bold uppercase tracking-wider text-purple-400 mb-5">Resumen del período</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-5">
                    <div>
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Total Unidades</span>
                        <span class="text-xl font-extrabold text-white block">{{ number_format($summary['total_units'], 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Total Ventas</span>
                        <span class="text-xl font-extrabold text-white block">$ {{ number_format($summary['total_sales'], 2, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Descuentos</span>
                        <span class="text-xl font-extrabold text-red-400 block">- $ {{ number_format(abs($summary['discounts_total']), 2, ',', '.') }}</span>
                        <span class="text-[10px] text-gray-500 block">{{ $summary['discounts_count'] }} registro(s)</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Unidades Negativas</span>
                        <span class="text-xl font-extrabold text-red-400 block">{{ number_format($summary['discounts_units'], 0, ',', '.') }}</span>
                        <span class="text-[10px] text-gray-500 block">en descuentos (no restan)</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Entradas Manuales</span>
                        <span class="text-xl font-extrabold text-emerald-400 block">{{ number_format($summary['manual_count'], 0, ',', '.') }}</span>
                        <span class="text-[10px] text-gray-500 block">registro(s)</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Importadas por Excel</span>
                        <span class="text-xl font-extrabold text-indigo-400 block">{{ number_format($summary['imported_count'], 0, ',', '.') }}</span>
                        <span class="text-[10px] text-gray-500 block">registro(s)</span>
                    </div>
                </div>
            </div>
            @endif
        @endif
    </main>

    <!-- Import Modal -->
    <div id="import-modal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <!-- Overlay background -->
            <div onclick="toggleModal('import-modal')" class="fixed inset-0 bg-[#070510]/80 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

            <!-- Modal Content Card -->
            <div class="relative inline-block align-bottom bg-[#0c0a18] border border-white/10 rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <div class="absolute -top-16 -right-16 w-32 h-32 rounded-full bg-purple-600/10 blur-xl pointer-events-none"></div>
                
                <div class="flex items-center justify-between pb-4 border-b border-white/5 mb-6">
                    <h3 class="text-lg font-bold text-white" id="modal-title">Importar Reporte de Operaciones</h3>
                    <button onclick="toggleModal('import-modal')" class="text-gray-400 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('sales.import') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase tracking-wider mb-2">Archivo del Reporte (.xlsx, .xls, .csv, .txt)</label>
                        
                        <!-- File Upload Dropzone box -->
                        <div class="relative border-2 border-dashed border-white/10 hover:border-purple-500/50 rounded-2xl p-6 text-center cursor-pointer bg-white/[0.01] hover:bg-white/[0.02] transition-all group">
                            <input type="file" name="report_file" id="report_file" required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                onchange="updateFileName(this)">
                            
                            <div class="space-y-2">
                                <svg class="w-10 h-10 text-purple-400 group-hover:scale-105 transition-transform mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <div class="text-sm font-semibold text-white">Haz clic o arrastra el archivo aquí</div>
                                <p class="text-xs text-gray-500">Admite formatos de reporte exportados directos de SNC Pharma.</p>
                            </div>
                        </div>
                        <div id="file-name-display" class="mt-3 text-xs text-purple-300 font-semibold hidden flex items-center space-x-1.5 justify-center bg-purple-500/10 p-2 rounded-xl border border-purple-500/20">
                            <svg class="w-4 h-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span id="selected-file-name"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase tracking-wider mb-2">Tasa de Cambio (Bs. por Dólar)</label>
                        <input type="number" step="0.0001" name="exchange_rate" id="exchange_rate" required
                            class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500/40 placeholder-gray-505 transition-all text-gray-300"
                            placeholder="Ej. 45.50">
                    </div>

                    <div class="flex items-center space-x-3.5 pt-4 border-t border-white/5">
                        <button type="button" onclick="toggleModal('import-modal')" 
                            class="flex-1 py-3 text-xs font-bold text-gray-400 hover:text-white bg-white/5 hover:bg-white/10 rounded-xl transition-all">
                            Cancelar
                        </button>
                        <button type="submit" 
                            class="flex-1 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white text-xs font-bold rounded-xl transition-all shadow-lg shadow-purple-600/20">
                            Procesar Reporte
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Simple Modal -->
    <div id="import-simple-modal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <!-- Overlay background -->
            <div onclick="toggleModal('import-simple-modal')" class="fixed inset-0 bg-[#070510]/80 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

            <!-- Modal Content Card -->
            <div class="relative inline-block align-bottom bg-[#0c0a18] border border-white/10 rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <div class="absolute -top-16 -right-16 w-32 h-32 rounded-full bg-amber-600/10 blur-xl pointer-events-none"></div>
                
                <div class="flex items-center justify-between pb-4 border-b border-white/5 mb-6">
                    <h3 class="text-lg font-bold text-white">Importar Reporte Simple (Improvisado)</h3>
                    <button onclick="toggleModal('import-simple-modal')" class="text-gray-400 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('sales.import-simple') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase tracking-wider mb-2">Archivo del Reporte (.xlsx, .xls, .csv, .txt)</label>
                        
                        <!-- File Upload Dropzone box -->
                        <div class="relative border-2 border-dashed border-white/10 hover:border-amber-500/50 rounded-2xl p-6 text-center cursor-pointer bg-white/[0.01] hover:bg-white/[0.02] transition-all group">
                            <input type="file" name="report_file" required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                onchange="updateFileNameSimple(this)">
                            
                            <div class="space-y-2">
                                <svg class="w-10 h-10 text-amber-400 group-hover:scale-105 transition-transform mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <div class="text-sm font-semibold text-white">Haz clic o arrastra el archivo aquí</div>
                                <p class="text-xs text-gray-500">Formato: Código, Productos, Cliente, Clase, Mes, Año, Unidades, Valores, Tasa Valor USD.</p>
                            </div>
                        </div>
                        <div id="file-name-display-simple" class="mt-3 text-xs text-amber-300 font-semibold hidden flex items-center space-x-1.5 justify-center bg-amber-500/10 p-2 rounded-xl border border-amber-500/20">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span id="selected-file-name-simple"></span>
                        </div>
                    </div>

                    <p class="text-xs text-gray-500 bg-white/[0.03] border border-white/5 rounded-xl p-3">
                        Este formato no reemplaza la data ya cargada: solo agrega o actualiza los registros improvisados de los meses incluidos en el archivo.
                    </p>

                    <div class="flex items-center space-x-3.5 pt-4 border-t border-white/5">
                        <button type="button" onclick="toggleModal('import-simple-modal')" 
                            class="flex-1 py-3 text-xs font-bold text-gray-400 hover:text-white bg-white/5 hover:bg-white/10 rounded-xl transition-all">
                            Cancelar
                        </button>
                        <button type="submit" 
                            class="flex-1 py-3 bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white text-xs font-bold rounded-xl transition-all shadow-lg shadow-amber-600/20">
                            Procesar Reporte
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Discounts TXT Modal -->
    <div id="import-discounts-modal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <!-- Overlay background -->
            <div onclick="toggleModal('import-discounts-modal')" class="fixed inset-0 bg-[#070510]/80 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

            <!-- Modal Content Card -->
            <div class="relative inline-block align-bottom bg-[#0c0a18] border border-white/10 rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <div class="absolute -top-16 -right-16 w-32 h-32 rounded-full bg-rose-600/10 blur-xl pointer-events-none"></div>
                
                <div class="flex items-center justify-between pb-4 border-b border-white/5 mb-6">
                    <h3 class="text-lg font-bold text-white">Importar Descuentos (TXT)</h3>
                    <button onclick="toggleModal('import-discounts-modal')" class="text-gray-400 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('sales.import-discounts') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase tracking-wider mb-2">Archivo de Devoluciones/Descuentos (.txt, .csv)</label>
                        
                        <!-- File Upload Dropzone box -->
                        <div class="relative border-2 border-dashed border-white/10 hover:border-rose-500/50 rounded-2xl p-6 text-center cursor-pointer bg-white/[0.01] hover:bg-white/[0.02] transition-all group">
                            <input type="file" name="report_file" accept=".txt,.csv" required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                onchange="updateFileNameDiscounts(this)">
                            
                            <div class="space-y-2">
                                <svg class="w-10 h-10 text-rose-400 group-hover:scale-105 transition-transform mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <div class="text-sm font-semibold text-white">Haz clic o arrastra el archivo aquí</div>
                                <p class="text-xs text-gray-500">Transacciones DEV con bloques de productos en valores negativos.</p>
                            </div>
                        </div>
                        <div id="file-name-display-discounts" class="mt-3 text-xs text-rose-300 font-semibold hidden flex items-center space-x-1.5 justify-center bg-rose-500/10 p-2 rounded-xl border border-rose-500/20">
                            <svg class="w-4 h-4 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span id="selected-file-name-discounts"></span>
                        </div>
                    </div>

                    <p class="text-xs text-gray-500 bg-white/[0.03] border border-white/5 rounded-xl p-3">
                        Solo se importan las filas con valores negativos (descuentos/devoluciones) y se <strong>reemplazan únicamente los descuentos existentes</strong> del mes del archivo — las ventas normales no se tocan.
                    </p>

                    <div class="flex items-center space-x-3.5 pt-4 border-t border-white/5">
                        <button type="button" onclick="toggleModal('import-discounts-modal')" 
                            class="flex-1 py-3 text-xs font-bold text-gray-400 hover:text-white bg-white/5 hover:bg-white/10 rounded-xl transition-all">
                            Cancelar
                        </button>
                        <button type="submit" 
                            class="flex-1 py-3 bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white text-xs font-bold rounded-xl transition-all shadow-lg shadow-rose-600/20">
                            Procesar TXT
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Invoices Modal -->
    <div id="import-invoices-modal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <!-- Overlay background -->
            <div onclick="toggleModal('import-invoices-modal')" class="fixed inset-0 bg-[#070510]/80 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

            <!-- Modal Content Card -->
            <div class="relative inline-block align-bottom bg-[#0c0a18] border border-white/10 rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <div class="absolute -top-16 -right-16 w-32 h-32 rounded-full bg-emerald-600/10 blur-xl pointer-events-none"></div>
                
                <div class="flex items-center justify-between pb-4 border-b border-white/5 mb-6">
                    <h3 class="text-lg font-bold text-white">Subir Facturas</h3>
                    <button onclick="toggleModal('import-invoices-modal')" class="text-gray-400 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('sales.import-invoices') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase tracking-wider mb-2">Archivos de Factura (.xlsx, .xls) — puedes seleccionar varios</label>
                        
                        <!-- File Upload Dropzone box -->
                        <div class="relative border-2 border-dashed border-white/10 hover:border-emerald-500/50 rounded-2xl p-6 text-center cursor-pointer bg-white/[0.01] hover:bg-white/[0.02] transition-all group">
                            <input type="file" name="report_files[]" accept=".xlsx,.xls" multiple required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                onchange="updateFileNameInvoices(this)">
                            
                            <div class="space-y-2">
                                <svg class="w-10 h-10 text-emerald-400 group-hover:scale-105 transition-transform mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <div class="text-sm font-semibold text-white">Haz clic o arrastra las facturas aquí</div>
                                <p class="text-xs text-gray-500">Formato FACTURA: cliente, RIF, fecha de emisión y productos.</p>
                            </div>
                        </div>
                        <div id="file-name-display-invoices" class="mt-3 text-xs text-emerald-300 font-semibold hidden flex items-center space-x-1.5 justify-center bg-emerald-500/10 p-2 rounded-xl border border-emerald-500/20">
                            <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span id="selected-file-name-invoices"></span>
                        </div>
                    </div>

                    <p class="text-xs text-gray-500 bg-white/[0.03] border border-white/5 rounded-xl p-3">
                        Las ventas de cada factura se <strong>suman</strong> a la data existente del mes de su fecha de emisión — nada se borra. Si vuelves a subir la misma factura, solo se reemplazan sus productos.
                    </p>

                    <div class="flex items-center space-x-3.5 pt-4 border-t border-white/5">
                        <button type="button" onclick="toggleModal('import-invoices-modal')" 
                            class="flex-1 py-3 text-xs font-bold text-gray-400 hover:text-white bg-white/5 hover:bg-white/10 rounded-xl transition-all">
                            Cancelar
                        </button>
                        <button type="submit" 
                            class="flex-1 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold rounded-xl transition-all shadow-lg shadow-emerald-600/20">
                            Procesar Facturas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="glass-card mt-auto border-t border-white/5 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center text-xs text-gray-500">
            &copy; 2026 SNC Pharma. Todos los derechos reservados. | Panel de Estadísticas Comerciales
        </div>
    </footer>
    </div>

    <!-- JS Logic -->
    <script>
        // Update only the exchange rate of the selected month
        function updateMonthRate() {
            const rate = prompt('Ingrese la nueva tasa de cambio (Bs/$) para este mes:');
            if (rate === null) return;
            const value = parseFloat(rate);
            if (isNaN(value) || value <= 0) {
                alert('La tasa debe ser un número mayor que 0.');
                return;
            }
            document.getElementById('update-rate-input').value = value.toFixed(2);
            document.getElementById('update-rate-form').submit();
        }

        // Dropdown de selección múltiple de productos
        function toggleProductDropdown(e) {
            e.stopPropagation();
            document.getElementById('product-dropdown').classList.toggle('hidden');
        }

        function filterProductOptions() {
            const term = document.getElementById('product-search').value.toLowerCase();
            document.querySelectorAll('#product-options .product-option').forEach(opt => {
                opt.style.display = opt.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        }

        function updateProductFilterLabel() {
            const n = document.querySelectorAll('#product-options input[type=checkbox]:checked').length;
            const label = document.getElementById('product-filter-label');
            label.textContent = n ? n + ' producto' + (n > 1 ? 's' : '') : 'Todos los productos';
            label.classList.toggle('text-purple-300', n > 0);
            label.classList.toggle('font-semibold', n > 0);
            label.classList.toggle('text-gray-400', n === 0);
        }

        document.addEventListener('click', function (e) {
            const wrap = document.getElementById('product-filter-wrap');
            const dd = document.getElementById('product-dropdown');
            if (wrap && dd && !dd.classList.contains('hidden') && !wrap.contains(e.target)) {
                dd.classList.add('hidden');
            }
        });

        // Modal Toggler
        function toggleModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal.classList.contains('hidden')) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            } else {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        // Auto-open a modal when arriving with ?open=modal-id (from sidebar on other pages)
        document.addEventListener('DOMContentLoaded', function () {
            const open = new URLSearchParams(window.location.search).get('open');
            if (open && document.getElementById(open)) {
                toggleModal(open);
            }
        });

        // Display Uploaded File Name
        function updateFileName(input) {
            const display = document.getElementById('file-name-display');
            const label = document.getElementById('selected-file-name');
            if (input.files && input.files[0]) {
                label.textContent = input.files[0].name;
                display.classList.remove('hidden');
            } else {
                display.classList.add('hidden');
            }
        }

        // Display Uploaded File Name (simple format)
        function updateFileNameSimple(input) {
            const display = document.getElementById('file-name-display-simple');
            const label = document.getElementById('selected-file-name-simple');
            if (input.files && input.files[0]) {
                label.textContent = input.files[0].name;
                display.classList.remove('hidden');
            } else {
                display.classList.add('hidden');
            }
        }

        // Display Uploaded File Name (discounts TXT)
        function updateFileNameDiscounts(input) {
            const display = document.getElementById('file-name-display-discounts');
            const label = document.getElementById('selected-file-name-discounts');
            if (input.files && input.files[0]) {
                label.textContent = input.files[0].name;
                display.classList.remove('hidden');
            } else {
                display.classList.add('hidden');
            }
        }

        // Display Uploaded File Names (invoices, multi-file)
        function updateFileNameInvoices(input) {
            const display = document.getElementById('file-name-display-invoices');
            const label = document.getElementById('selected-file-name-invoices');
            if (input.files && input.files.length > 0) {
                const names = Array.from(input.files).map(f => f.name);
                label.textContent = names.length + ' archivo(s): ' + names.join(', ');
                display.classList.remove('hidden');
            } else {
                display.classList.add('hidden');
            }
        }

        // Clients Accordion Toggle
        function toggleClientDetails(clientCode) {
            const details = document.getElementById('details-' + clientCode);
            const icon = document.getElementById('icon-' + clientCode);
            if (details.classList.contains('hidden')) {
                details.classList.remove('hidden');
                icon.classList.add('rotate-180');
            } else {
                details.classList.add('hidden');
                icon.classList.remove('rotate-180');
            }
        }

        // Client Search Filter
        function filterClients() {
            const searchInput = document.getElementById('search-input');
            if (!searchInput) return;
            
            // Normalizar para eliminar acentos/diacríticos y buscar de forma insensible
            const searchVal = searchInput.value.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
            const cards = document.getElementsByClassName('client-card');
            
            for (let i = 0; i < cards.length; i++) {
                const rawName = cards[i].getAttribute('data-name') || '';
                const name = rawName.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
                if (name.includes(searchVal)) {
                    cards[i].style.display = "";
                } else {
                    cards[i].style.display = "none";
                }
            }
        }

        // Fullscreen Toggle
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().then(() => {
                    updateFullscreenIcon(true);
                    showChartsOnly(true);
                }).catch(err => {
                    console.error('Error al entrar en pantalla completa:', err);
                });
            } else {
                document.exitFullscreen().then(() => {
                    updateFullscreenIcon(false);
                    showChartsOnly(false);
                }).catch(err => {
                    console.error('Error al salir de pantalla completa:', err);
                });
            }
        }

        // Show only charts in fullscreen mode
        function showChartsOnly(showOnlyCharts) {
            const nav = document.querySelector('aside');
            const topbar = document.querySelector('header');
            const filterBar = document.querySelector('.flex.flex-col.sm\\:flex-row.sm\\:items-center.sm\\:justify-between.gap-4.mb-8');
            const searchSection = document.querySelector('.mb-6.flex.flex-col.sm\\:flex-row');
            const clientsContainer = document.getElementById('clients-container');
            const footer = document.querySelector('footer');
            const chartsContainer = document.getElementById('charts-container');
            const additionalChartsContainer = document.getElementById('additional-charts-container');
            const main = document.querySelector('main');
            const sidebarWrapper = document.querySelector('.lg\\:pl-64');
            const exitBtn = document.getElementById('exit-fullscreen-btn');

            if (showOnlyCharts) {
                // Hide all non-chart elements
                if (nav) nav.style.display = 'none';
                if (topbar) topbar.style.display = 'none';
                if (filterBar) filterBar.style.display = 'none';
                if (searchSection) searchSection.style.display = 'none';
                if (clientsContainer) clientsContainer.style.display = 'none';
                if (footer) footer.style.display = 'none';
                
                // Show floating exit button
                if (exitBtn) exitBtn.classList.remove('hidden');
                
                // Show only charts and adjust layout
                if (chartsContainer) {
                    chartsContainer.style.display = 'grid';
                    chartsContainer.style.gridTemplateColumns = 'repeat(2, 1fr)';
                    chartsContainer.style.gap = '2rem';
                    chartsContainer.style.padding = '2rem';
                    chartsContainer.style.height = '50vh';
                }
                if (additionalChartsContainer) {
                    additionalChartsContainer.style.display = 'grid';
                    additionalChartsContainer.style.gridTemplateColumns = 'repeat(2, 1fr)';
                    additionalChartsContainer.style.gap = '2rem';
                    additionalChartsContainer.style.padding = '0 2rem 2rem 2rem';
                    additionalChartsContainer.style.height = '50vh';
                }
                if (main) {
                    main.style.padding = '0';
                    main.style.maxWidth = '100%';
                }
                if (sidebarWrapper) {
                    sidebarWrapper.style.paddingLeft = '0';
                }
            } else {
                // Restore all elements
                if (nav) nav.style.display = '';
                if (topbar) topbar.style.display = '';
                if (filterBar) filterBar.style.display = '';
                if (searchSection) searchSection.style.display = '';
                if (clientsContainer) clientsContainer.style.display = '';
                if (footer) footer.style.display = '';
                
                // Hide floating exit button
                if (exitBtn) exitBtn.classList.add('hidden');
                
                // Restore charts layout
                if (chartsContainer) {
                    chartsContainer.style.display = '';
                    chartsContainer.style.gridTemplateColumns = '';
                    chartsContainer.style.gap = '';
                    chartsContainer.style.padding = '';
                    chartsContainer.style.height = '';
                }
                if (additionalChartsContainer) {
                    additionalChartsContainer.style.display = '';
                    additionalChartsContainer.style.gridTemplateColumns = '';
                    additionalChartsContainer.style.gap = '';
                    additionalChartsContainer.style.padding = '';
                    additionalChartsContainer.style.height = '';
                }
                if (main) {
                    main.style.padding = '';
                    main.style.maxWidth = '';
                }
                if (sidebarWrapper) {
                    sidebarWrapper.style.paddingLeft = '';
                }
            }
        }

        // Update fullscreen icon based on state
        function updateFullscreenIcon(isFullscreen) {
            const icon = document.getElementById('fullscreen-icon');
            const btnText = document.querySelector('#fullscreen-btn span');
            if (!icon) return;
            if (isFullscreen) {
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />';
                if (btnText) btnText.textContent = 'Salir de Pantalla Completa';
            } else {
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />';
                if (btnText) btnText.textContent = 'Pantalla Completa';
            }
        }

        // Listen for fullscreen change events (e.g., when user presses ESC)
        document.addEventListener('fullscreenchange', () => {
            const isFullscreen = !!document.fullscreenElement;
            updateFullscreenIcon(isFullscreen);
            showChartsOnly(isFullscreen);
        });

        @if ($hasData)
        // ----------------- CHARTS INITIALIZATION -----------------
        Chart.defaults.color = '#9ca3af';
        Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';

        // View type from server
        const viewType = '{{ $viewType }}';

        // 1. Sales Trend Line Chart (Dynamic from DB)
        const trendData = {!! json_encode($monthlyTrend) !!};
        const trendLabels = trendData.map(item => item.label);
        const trendTotals = trendData.map(item => viewType === 'units' ? item.total_qty : item.total_sales);

        const salesTrendCtx = document.getElementById('salesTrendChart').getContext('2d');
        const salesGradient = salesTrendCtx.createLinearGradient(0, 0, 0, 300);
        salesGradient.addColorStop(0, 'rgba(168, 85, 247, 0.4)');
        salesGradient.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

        new Chart(salesTrendCtx, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [{
                    label: viewType === 'units' ? 'Unidades' : 'Facturación ($)',
                    data: trendTotals,
                    borderColor: '#a855f7',
                    borderWidth: 3,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: '#fff',
                    pointHoverRadius: 6,
                    fill: true,
                    backgroundColor: salesGradient,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (viewType === 'units') {
                                    return context.raw.toLocaleString('es-VE', {maximumFractionDigits: 0}) + ' unidades';
                                } else {
                                    return '$ ' + context.raw.toLocaleString('es-VE', {minimumFractionDigits: 2});
                                }
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: { color: 'rgba(255, 255, 255, 0.04)' },
                        ticks: {
                            callback: function(value) {
                                if (viewType === 'units') {
                                    return value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k';
                                } else {
                                    return '$ ' + (value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k');
                                }
                            }
                        }
                    },
                    x: { grid: { display: false } }
                }
            }
        });

        // 1b. Year-over-Year Comparison Chart
        const yearCmp = {!! json_encode($yearComparison) !!};
        if (yearCmp) {
            const cmpLabels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            const cmpCtx = document.getElementById('yearCompareChart').getContext('2d');
            const cmpStyles = [
                { borderColor: '#a855f7', backgroundColor: '#a855f7', borderWidth: 3, pointBackgroundColor: '#6366f1' },
                { borderColor: '#06b6d4', backgroundColor: '#06b6d4', borderWidth: 2, borderDash: [6, 4], pointRadius: 3 },
                { borderColor: '#f59e0b', backgroundColor: '#f59e0b', borderWidth: 2, borderDash: [2, 3], pointRadius: 3 }
            ];
            new Chart(cmpCtx, {
                type: 'line',
                data: {
                    labels: cmpLabels,
                    datasets: yearCmp.years.map((y, i) => Object.assign({
                        label: String(y.year),
                        data: viewType === 'units' ? y.units : y.sales,
                        pointBorderColor: '#fff',
                        pointHoverRadius: 6,
                        tension: 0.35
                    }, cmpStyles[i] || cmpStyles[cmpStyles.length - 1]))
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            labels: { boxWidth: 12, boxHeight: 12, usePointStyle: true }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const val = context.raw;
                                    if (viewType === 'units') {
                                        return context.dataset.label + ': ' + val.toLocaleString('es-VE', {maximumFractionDigits: 0}) + ' unidades';
                                    } else {
                                        return context.dataset.label + ': $ ' + val.toLocaleString('es-VE', {minimumFractionDigits: 2});
                                    }
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            grid: { color: 'rgba(255, 255, 255, 0.04)' },
                            ticks: {
                                callback: function(value) {
                                    if (viewType === 'units') {
                                        return value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k';
                                    } else {
                                        return '$ ' + (value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k');
                                    }
                                }
                            }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // 2. Class Distribution Doughnut Chart (Dynamic from DB)
        const classData = {!! json_encode($salesByClass) !!};
        const classLabels = classData.map(item => item.client_class);
        const classTotals = classData.map(item => parseFloat(viewType === 'units' ? item.total_qty : item.total_sales));

        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: classLabels,
                datasets: [{
                    data: classTotals,
                    backgroundColor: [
                        '#6366f1',
                        '#a855f7',
                        '#ec4899',
                        '#f59e0b',
                        '#10b981',
                        '#06b6d4',
                        '#ef4444',
                        '#8b5cf6',
                        '#f97316',
                        '#14b8a6'
                    ],
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            font: { size: 12 },
                            color: '#9ca3af',
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.raw || 0;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = ((value / total) * 100).toFixed(1);
                                if (viewType === 'units') {
                                    return label + ': ' + value.toLocaleString('es-VE', {maximumFractionDigits: 0}) + ' unidades (' + percentage + '%)';
                                } else {
                                    return label + ': $ ' + value.toLocaleString('es-VE', {minimumFractionDigits: 2}) + ' (' + percentage + '%)';
                                }
                            }
                        }
                    },
                    datalabels: {
                        color: '#fff',
                        font: { weight: 'bold', size: 11 },
                        textShadowBlur: 6,
                        textShadowColor: 'rgba(0, 0, 0, 0.6)',
                        textAlign: 'center',
                        display: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            return total > 0 && (context.dataset.data[context.dataIndex] / total) >= 0.04;
                        },
                        formatter: function(value, context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const pct = ((value / total) * 100).toFixed(1) + '%';
                            const label = viewType === 'units'
                                ? value.toLocaleString('es-VE', {maximumFractionDigits: 0}) + ' uds'
                                : '$ ' + value.toLocaleString('es-VE', {maximumFractionDigits: 0});
                            return [label, pct];
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });

        // 3. Top Products Bar Chart
        const productData = {!! json_encode($salesByProduct) !!};
        const productLabels = productData.map(item => item.product_description.substring(0, 30) + (item.product_description.length > 30 ? '...' : ''));
        const productTotals = productData.map(item => parseFloat(viewType === 'units' ? item.total_qty : item.total_sales));

        const productsCtx = document.getElementById('productsBarChart').getContext('2d');
        const productGradient = productsCtx.createLinearGradient(0, 0, 0, 400);
        productGradient.addColorStop(0, 'rgba(16, 185, 129, 0.8)');
        productGradient.addColorStop(1, 'rgba(16, 185, 129, 0.2)');

        new Chart(productsCtx, {
            type: 'bar',
            data: {
                labels: productLabels,
                datasets: [{
                    label: viewType === 'units' ? 'Unidades' : 'Ventas ($)',
                    data: productTotals,
                    backgroundColor: productGradient,
                    borderColor: '#10b981',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (viewType === 'units') {
                                    return context.raw.toLocaleString('es-VE', {maximumFractionDigits: 0}) + ' unidades';
                                } else {
                                    return '$ ' + context.raw.toLocaleString('es-VE', {minimumFractionDigits: 2});
                                }
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(255, 255, 255, 0.04)' },
                        ticks: {
                            callback: function(value) {
                                if (viewType === 'units') {
                                    return value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k';
                                } else {
                                    return '$ ' + (value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k');
                                }
                            }
                        }
                    },
                    y: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 11 },
                            color: '#9ca3af'
                        }
                    }
                }
            }
        });

        // 3b. Fullscreen modal con TODOS los productos (barras HTML, responsive real)
        const allProductData = {!! json_encode($allProducts) !!};

        function escHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        }

        function openProductsFullModal() {
            const modal = document.getElementById('products-full-modal');
            const list = document.getElementById('products-full-list');
            if (!list.dataset.built) {
                const val = item => parseFloat(viewType === 'units' ? item.total_qty : item.total_sales);
                const fmt = v => viewType === 'units'
                    ? v.toLocaleString('es-VE', {maximumFractionDigits: 0}) + ' uds'
                    : '$ ' + v.toLocaleString('es-VE', {minimumFractionDigits: 2});
                const max = Math.max(...allProductData.map(val), 1);
                list.innerHTML = allProductData.map((item, i) => {
                    const v = val(item);
                    const pct = v > 0 ? Math.max((v / max) * 100, 1.5) : 0;
                    const name = item.product_description || 'Sin descripción';
                    return `<div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3">
                        <div class="w-full sm:w-64 shrink-0 text-left sm:text-right">
                            <div class="text-xs text-gray-200 truncate" title="${escHtml(name)}">${escHtml(name)}</div>
                            <div class="text-[10px] text-gray-500 truncate">${escHtml(item.product_code || '')}</div>
                        </div>
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="flex-1 h-5 bg-white/5 rounded-md overflow-hidden min-w-8">
                                <div class="h-full rounded-md bg-gradient-to-r from-emerald-500/40 to-emerald-400" style="width:${pct}%"></div>
                            </div>
                            <div class="shrink-0 whitespace-nowrap text-right text-xs font-semibold text-emerald-300 tabular-nums">${fmt(v)}</div>
                        </div>
                    </div>`;
                }).join('');
                list.dataset.built = '1';
                document.getElementById('products-full-count').textContent = allProductData.length + ' productos';
            }
            if (modal.classList.contains('hidden')) {
                toggleModal('products-full-modal');
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !document.getElementById('products-full-modal').classList.contains('hidden')) {
                toggleModal('products-full-modal');
            }
        });

        // 4. Top Clients Bar Chart
        const clientData = {!! json_encode($salesByClient->take(15)) !!};
        const clientLabels = clientData.map(item => item.name.substring(0, 25) + (item.name.length > 25 ? '...' : ''));
        const clientTotals = clientData.map(item => parseFloat(viewType === 'units' ? item.total_qty : item.total_sales));

        const clientsCtx = document.getElementById('clientsBarChart').getContext('2d');
        const clientGradient = clientsCtx.createLinearGradient(0, 0, 0, 400);
        clientGradient.addColorStop(0, 'rgba(236, 72, 153, 0.8)');
        clientGradient.addColorStop(1, 'rgba(236, 72, 153, 0.2)');

        new Chart(clientsCtx, {
            type: 'bar',
            data: {
                labels: clientLabels,
                datasets: [{
                    label: viewType === 'units' ? 'Unidades' : 'Ventas ($)',
                    data: clientTotals,
                    backgroundColor: clientGradient,
                    borderColor: '#ec4899',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (viewType === 'units') {
                                    return context.raw.toLocaleString('es-VE', {maximumFractionDigits: 0}) + ' unidades';
                                } else {
                                    return '$ ' + context.raw.toLocaleString('es-VE', {minimumFractionDigits: 2});
                                }
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(255, 255, 255, 0.04)' },
                        ticks: {
                            callback: function(value) {
                                if (viewType === 'units') {
                                    return value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k';
                                } else {
                                    return '$ ' + (value >= 1e6 ? (value/1e6).toFixed(1) + 'M' : (value/1e3).toFixed(0) + 'k');
                                }
                            }
                        }
                    },
                    y: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 11 },
                            color: '#9ca3af'
                        }
                    }
                }
            }
        });
        // 5. Costo Promedio Chart — X: productos, Y: precio unitario promedio (ventas/cantidad)
        // Uses a fixed dataset always ordered by total_sales, independent of viewType
        const scatterRawData = {!! json_encode($salesByProductForAvgCost) !!};

        const cpProducts = scatterRawData
            .filter(p => parseFloat(p.total_qty) > 0)
            .map(p => ({
                label: p.product_description.length > 30 ? p.product_description.substring(0, 30) + '…' : p.product_description,
                fullLabel: p.product_description,
                qty: parseFloat(p.total_qty),
                sales: parseFloat(p.total_sales),
                unitPrice: parseFloat(p.total_sales) / parseFloat(p.total_qty)
            }));

        // Overall average unit price
        const cpAvgPrice = cpProducts.reduce((s, p) => s + p.unitPrice, 0) / (cpProducts.length || 1);

        const cpLabels    = cpProducts.map(p => p.label);
        const cpUnitPrices = cpProducts.map(p => p.unitPrice);

        const cpColors = [
            '#a855f7','#6366f1','#ec4899','#10b981','#f59e0b',
            '#06b6d4','#ef4444','#8b5cf6','#f97316','#14b8a6',
            '#3b82f6','#84cc16','#e879f9','#fb7185','#34d399'
        ];

        const avgCostCtx = document.getElementById('avgCostChart').getContext('2d');
        new Chart(avgCostCtx, {
            type: 'line',
            data: {
                labels: cpLabels,
                datasets: [
                    // Smooth curve connecting product points
                    {
                        label: '_curve',
                        data: cpUnitPrices,
                        borderColor: 'rgba(139, 92, 246, 0.25)',
                        borderWidth: 2,
                        tension: 0.45,
                        fill: false,
                        pointBackgroundColor: cpColors.map((c, i) => (cpColors[i % cpColors.length]) + 'cc'),
                        pointBorderColor: cpColors.map((c, i) => cpColors[i % cpColors.length]),
                        pointRadius: 8,
                        pointHoverRadius: 11,
                        pointBorderWidth: 1.5,
                        order: 2,
                    },
                    // Horizontal average line
                    {
                        label: 'Precio promedio',
                        data: cpProducts.map(() => cpAvgPrice),
                        borderColor: 'rgba(251, 191, 36, 0.75)',
                        borderWidth: 2,
                        borderDash: [6, 4],
                        pointRadius: 0,
                        pointHitRadius: 12,
                        pointHoverRadius: 5,
                        pointHoverBackgroundColor: 'rgba(251, 191, 36, 1)',
                        pointHoverBorderColor: 'rgba(251, 191, 36, 1)',
                        fill: false,
                        tension: 0,
                        order: 1,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 14,
                            font: { size: 10 },
                            color: '#9ca3af',
                            usePointStyle: true,
                            pointStyle: 'circle',
                            filter: item => item.text !== '_curve'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            title: function(items) {
                                if (items.length && items[0].dataset.label === 'Precio promedio') {
                                    return 'Promedio general';
                                }
                                return items.length ? items[0].label : '';
                            },
                            label: function(context) {
                                if (context.dataset.label === 'Precio promedio') {
                                    return '$ ' + cpAvgPrice.toLocaleString('es-VE', { minimumFractionDigits: 2 });
                                }
                                if (context.dataset.label === '_curve') {
                                    const p = cpProducts[context.dataIndex];
                                    return [
                                        p.fullLabel,
                                        'Precio unit: $ ' + p.unitPrice.toLocaleString('es-VE', { minimumFractionDigits: 2 }),
                                        'Ventas: $ ' + p.sales.toLocaleString('es-VE', { minimumFractionDigits: 2 }),
                                        'Cant: ' + p.qty.toLocaleString('es-VE', { maximumFractionDigits: 0 })
                                    ];
                                }
                                return null;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: { display: true, text: 'Producto', color: '#6b7280', font: { size: 12 } },
                        grid: { color: 'rgba(255,255,255,0.03)' },
                        ticks: { color: '#6b7280', font: { size: 9 }, maxRotation: 35, minRotation: 25 }
                    },
                    y: {
                        title: { display: true, text: 'Precio Unitario Promedio ($)', color: '#6b7280', font: { size: 12 } },
                        grid: { color: 'rgba(255,255,255,0.04)' },
                        ticks: {
                            color: '#9ca3af',
                            callback: v => '$ ' + (v >= 1e6 ? (v/1e6).toFixed(1)+'M' : v >= 1000 ? (v/1000).toFixed(0)+'k' : v.toFixed(0))
                        }
                    }
                }
            }
        });
        @endif
    </script>
</body>
</html>
