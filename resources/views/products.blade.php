<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SNC Pharma - Productos</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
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
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <!-- Background glow -->
    <div class="absolute top-0 right-0 w-[500px] h-[500px] rounded-full bg-indigo-500/5 blur-[120px] pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[500px] h-[500px] rounded-full bg-purple-500/5 blur-[120px] pointer-events-none"></div>

    <!-- Navigation Header -->
    @include('layouts.sidebar')

    <div id="main-wrapper" class="lg:pl-64 flex flex-col min-h-screen">
        @include('layouts.topbar', ['title' => 'Productos', 'subtitle' => 'Catálogo de ventas'])


    <!-- Main Content -->
    <main class="flex-grow relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

        <!-- Title -->
        <div class="mb-8">
            <h1 class="text-3xl font-extrabold text-white tracking-tight">Catálogo de Productos</h1>
            <p class="text-gray-400 text-sm mt-1">Todos los productos vendidos — sin descuentos, devoluciones ni notas de crédito.</p>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="glass-card rounded-2xl p-5">
                <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Productos únicos</span>
                <span class="text-2xl font-extrabold text-white">{{ number_format($totals->products_count ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="glass-card rounded-2xl p-5">
                <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Unidades vendidas</span>
                <span class="text-2xl font-extrabold text-white">{{ number_format($totals->total_qty ?? 0, 0, ',', '.') }}</span>
            </div>
            <div class="glass-card rounded-2xl p-5">
                <span class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold block mb-1">Ventas totales (USD)</span>
                <span class="text-2xl font-extrabold text-emerald-400">$ {{ number_format($totals->total_sales_usd ?? 0, 2, ',', '.') }}</span>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="glass-card rounded-2xl p-6 mb-8">
            <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <!-- Month Filter -->
                <div>
                    <label for="filter-month" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Mes del reporte</label>
                    <select id="filter-month" name="month"
                        style="background-color: #0c0a18; color: #fff;"
                        class="w-full bg-white/5 border border-white/10 hover:border-white/20 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/40 cursor-pointer transition-all">
                        <option value="" style="background-color: #0c0a18; color: #fff;">Todos los meses</option>
                        @foreach ($months as $m)
                            <option value="{{ $m['val'] }}" {{ $selectedMonthVal === $m['val'] ? 'selected' : '' }} style="background-color: #0c0a18; color: #fff;">{{ $m['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Text Search -->
                <div class="sm:col-span-2">
                    <label for="filter-search" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Producto o Código</label>
                    <input type="text" id="filter-search" name="search" value="{{ $search }}"
                        class="w-full bg-white/5 border border-white/10 hover:border-white/20 rounded-xl px-4 py-2.5 text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/40 placeholder-gray-500 transition-all"
                        placeholder="Ej: MIRATOP, 764451277311...">
                </div>

                <!-- Search Actions -->
                <div class="flex items-center space-x-2">
                    <button type="submit"
                        class="flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition-all shadow-lg shadow-indigo-600/20 flex items-center justify-center gap-1.5 h-10">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        Filtrar
                    </button>
                    @if($selectedMonthVal || $search)
                        <a href="{{ route('products.index') }}"
                            class="px-4 py-2.5 bg-white/5 hover:bg-white/10 border border-white/10 text-white text-xs font-bold rounded-xl transition-all h-10 flex items-center justify-center">
                            Limpiar
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Products Table -->
        <div class="glass-card rounded-2xl overflow-hidden">
            @php
                $sortLink = function (string $key, string $label, string $align = 'left') use ($sort, $direction) {
                    $nextDir = ($sort === $key && $direction === 'asc') ? 'desc' : 'asc';
                    $url = route('products.index', array_merge(request()->query(), ['sort' => $key, 'direction' => $nextDir]));
                    $arrow = $sort === $key ? ($direction === 'asc' ? '↑' : '↓') : '';
                    $active = $sort === $key ? 'text-purple-300' : 'text-purple-400 hover:text-purple-300';
                    return '<a href="' . $url . '" class="' . $active . ' inline-flex items-center gap-1 transition-colors">'
                        . $label . ' <span class="text-[11px]">' . $arrow . '</span></a>';
                };
            @endphp
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-white/[0.02] text-[10px] font-bold uppercase tracking-wider text-purple-400 border-b border-white/5">
                            <th class="px-6 py-4">{!! $sortLink('name', 'Producto') !!}</th>
                            <th class="px-6 py-4">{!! $sortLink('code', 'Código') !!}</th>
                            <th class="px-6 py-4 text-right">{!! $sortLink('qty', 'Unidades') !!}</th>
                            <th class="px-6 py-4 text-right">{!! $sortLink('sales', 'Ventas (USD)') !!}</th>
                            <th class="px-6 py-4 text-right">{!! $sortLink('clients', 'Clientes') !!}</th>
                            <th class="px-6 py-4 text-center">{!! $sortLink('last_date', 'Último mes') !!}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 text-xs text-gray-300">
                        @forelse ($products as $product)
                            <tr class="hover:bg-white/[0.01] transition-all">
                                <td class="px-6 py-3.5">
                                    <span class="block text-white font-medium">{{ $product->product_description ?: 'Sin descripción' }}</span>
                                </td>
                                <td class="px-6 py-3.5 font-mono text-[11px] text-gray-400 whitespace-nowrap">
                                    {{ $product->product_code }}
                                </td>
                                <td class="px-6 py-3.5 text-right font-semibold text-white whitespace-nowrap">
                                    {{ number_format($product->total_qty, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-right text-emerald-400 font-semibold whitespace-nowrap">
                                    $ {{ number_format($product->total_sales_usd, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-right text-indigo-300 whitespace-nowrap">
                                    {{ number_format($product->clients_count, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-center text-gray-400 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($product->last_date)->format('m/Y') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    No se encontraron productos para los filtros aplicados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Custom Pagination -->
            <div class="px-6 py-4 border-t border-white/5 font-medium">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="text-xs text-gray-500">
                        Mostrando <span class="text-white font-semibold">{{ $products->firstItem() ?? 0 }}</span> a <span class="text-white font-semibold">{{ $products->lastItem() ?? 0 }}</span> de <span class="text-white font-semibold">{{ $products->total() }}</span> productos
                    </div>
                    <div class="flex items-center space-x-1">
                        @if ($products->onFirstPage())
                            <span class="px-3.5 py-2 text-xs text-gray-600 bg-white/[0.01] border border-white/5 rounded-xl cursor-not-allowed">Anterior</span>
                        @else
                            <a href="{{ $products->previousPageUrl() }}" class="px-3.5 py-2 text-xs text-white bg-white/5 hover:bg-white/10 border border-white/10 rounded-xl transition-all">Anterior</a>
                        @endif

                        @php
                            $start = max($products->currentPage() - 2, 1);
                            $end = min($start + 4, $products->lastPage());
                            if ($end - $start < 4) {
                                $start = max($end - 4, 1);
                            }
                        @endphp

                        @if($start > 1)
                            <a href="{{ $products->url(1) }}" class="w-9 h-9 flex items-center justify-center text-xs rounded-xl border {{ $products->currentPage() == 1 ? 'bg-purple-600 text-white border-purple-500 shadow-lg shadow-purple-600/20' : 'bg-white/5 hover:bg-white/10 border-white/10 text-white' }}">1</a>
                            @if($start > 2)
                                <span class="text-gray-600 text-xs px-1">...</span>
                            @endif
                        @endif

                        @for ($i = $start; $i <= $end; $i++)
                            <a href="{{ $products->url($i) }}" class="w-9 h-9 flex items-center justify-center text-xs rounded-xl border {{ $products->currentPage() == $i ? 'bg-purple-600 text-white border-purple-500 shadow-lg shadow-purple-600/20' : 'bg-white/5 hover:bg-white/10 border-white/10 text-white' }}">{{ $i }}</a>
                        @endfor

                        @if($end < $products->lastPage())
                            @if($end < $products->lastPage() - 1)
                                <span class="text-gray-600 text-xs px-1">...</span>
                            @endif
                            <a href="{{ $products->url($products->lastPage()) }}" class="w-9 h-9 flex items-center justify-center text-xs rounded-xl border {{ $products->currentPage() == $products->lastPage() ? 'bg-purple-600 text-white border-purple-500 shadow-lg shadow-purple-600/20' : 'bg-white/5 hover:bg-white/10 border-white/10 text-white' }}">{{ $products->lastPage() }}</a>
                        @endif

                        @if ($products->hasMorePages())
                            <a href="{{ $products->nextPageUrl() }}" class="px-3.5 py-2 text-xs text-white bg-white/5 hover:bg-white/10 border border-white/10 rounded-xl transition-all">Siguiente</a>
                        @else
                            <span class="px-3.5 py-2 text-xs text-gray-600 bg-white/[0.01] border border-white/5 rounded-xl cursor-not-allowed">Siguiente</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>
    </div>
</body>
</html>
