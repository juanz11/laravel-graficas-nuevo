<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    /**
     * Display the sales statistics dashboard.
     */
    public function index(Request $request)
    {
        // 1. Obtener todos los meses con reportes disponibles
        $availableDates = Sale::select('report_date')
            ->distinct()
            ->orderBy('report_date', 'desc')
            ->pluck('report_date');

        // Formatear los meses para el selector
        $months = $availableDates->map(function ($date) {
            $carbon = Carbon::parse($date);
            return [
                'val' => $carbon->format('Y-m-d'),
                'label' => $this->getSpanishMonthName($carbon->month) . ' ' . $carbon->year,
            ];
        });

        // 2. Determinar el mes/año seleccionado
        [$selectedMonthVal, $selectedYearOnly] = $this->resolvePeriod($request, $availableDates);

        if ($selectedMonthVal) {
            $selectedMonth = Carbon::parse($selectedMonthVal);
            $selectedMonthLabel = $this->getSpanishMonthName($selectedMonth->month) . ' ' . $selectedMonth->year;
        } elseif ($selectedYearOnly) {
            $selectedMonthLabel = 'Año ' . $selectedYearOnly;
        } else {
            $selectedMonthLabel = 'Todos los meses';
        }

        // Para repoblar los inputs del filtro
        $filterMonth = $selectedMonthVal ? (int) Carbon::parse($selectedMonthVal)->month : null;
        $filterYear = $selectedMonthVal ? (int) Carbon::parse($selectedMonthVal)->year : $selectedYearOnly;

        // 3. Obtener filtros
        $selectedClient = $request->input('client');
        $selectedClass = $request->input('class');
        // Selección múltiple: product[] llega como array; cada valor puede ser un
        // código o "code1,code2" (cluster de variantes). También acepta el texto
        // libre legacy (?product=FOMESIT) que matchea por descripción.
        $selectedProducts = array_values(array_filter((array) $request->input('product', []), fn ($v) => trim((string) $v) !== ''));
        $selectedProductCodes = collect($selectedProducts)
            ->flatMap(fn ($v) => explode(',', (string) $v))
            ->map(fn ($v) => trim($v))->filter()->unique()->values()->all();
        $selectedProduct = $selectedProducts[0] ?? null;
        $viewType = $request->input('view_type', 'units'); // 'units' or 'sales'

        $applyProductFilter = function ($q) use ($selectedProductCodes, $selectedProducts) {
            if (! $selectedProductCodes && ! $selectedProducts) {
                return;
            }
            $q->where(function ($w) use ($selectedProductCodes, $selectedProducts) {
                if ($selectedProductCodes) {
                    $w->whereIn('product_code', $selectedProductCodes);
                }
                foreach ($selectedProducts as $p) {
                    $w->orWhere('product_description', 'like', '%' . $p . '%');
                }
            });
        };

        // 4. Consultar los datos filtrados por mes y filtros adicionales
        $query = Sale::query();
        $this->applyPeriodFilter($query, $selectedMonthVal, $selectedYearOnly);

        if ($selectedClient) {
            $query->where('client_code', $selectedClient);
        }

        if ($selectedClass) {
            $query->where('client_class', $selectedClass);
        }

        $applyProductFilter($query);

        // Include all products including discounts: they subtract from sales totals
        // but are excluded from unit counts (see Sale::is_discount)
        $sales = $query->get();

        // 5. Calcular KPIs principales
        $totalSalesUsd = $sales->sum(fn($s) => $s->signedAmount('total_sales') / ((float) $s->exchange_rate ?: 1));
        $totalUtilityUsd = $sales->sum(fn($s) => $s->signedAmount('total_utility') / ((float) $s->exchange_rate ?: 1));

        $kpis = [
            'total_sales' => $totalSalesUsd,
            'total_cost' => $sales->sum(fn($s) => $s->signedAmount('total_cost') / ((float) $s->exchange_rate ?: 1)),
            'total_utility' => $totalUtilityUsd,
            'total_quantity' => $sales->reject(fn($s) => Sale::isDiscountDescription($s->product_description))->sum('quantity'),
            'utility_margin' => $totalSalesUsd > 0
                ? ($totalUtilityUsd / $totalSalesUsd) * 100
                : 0,
        ];

        // 5b. Resumen general del período filtrado
        $discountRows = $sales->filter(fn($s) => $s->is_discount);
        $summary = [
            'total_units' => $kpis['total_quantity'],
            'total_sales' => $totalSalesUsd,
            'discounts_count' => $discountRows->count(),
            'discounts_total' => $discountRows->sum(fn($s) => $s->signedAmount('total_sales') / ((float) $s->exchange_rate ?: 1)),
            'discounts_units' => $discountRows->sum('quantity'),
            'manual_count' => $sales->filter(fn($s) => $s->is_manual)->count(),
            'imported_count' => $sales->reject(fn($s) => $s->is_manual)->count(),
        ];

        // 6. Agrupar ventas por Clase de cliente (sin filtros de cliente/producto para mostrar distribución general)
        $classQuery = Sale::query();
        $this->applyPeriodFilter($classQuery, $selectedMonthVal, $selectedYearOnly);
        $salesByClass = $classQuery
            ->select('client_class', DB::raw('SUM(' . Sale::signedAmountSql('total_sales') . ' / COALESCE(NULLIF(exchange_rate, 0), 1)) as total_sales'), DB::raw('SUM(' . Sale::unitsExcludingDiscountsSql() . ') as total_qty'))
            ->groupBy('client_class')
            ->orderBy($viewType === 'units' ? 'total_qty' : 'total_sales', 'desc')
            ->get();

        // 7. Agrupar ventas por Cliente (usando la misma consulta base para consistencia)
        $salesByClient = $sales->groupBy('client_code')->map(function ($clientSales) use ($viewType) {
            $first = $clientSales->first();

            $groupedItems = $this->clusterProducts($clientSales->map(fn ($s) => (object) [
                'product_code' => $s->product_code,
                'product_description' => $s->product_description,
                'client_code' => $s->client_code,
                'qty' => Sale::isDiscountDescription($s->product_description) ? 0 : $s->quantity,
                'usd' => $s->signedAmount('total_sales') / ((float) $s->exchange_rate ?: 1),
                'last_date' => $s->report_date,
            ]))
                ->map(fn ($p) => (object) [
                    'product_code' => $p->product_code,
                    'product_description' => $p->product_description,
                    'quantity' => $p->total_qty,
                    'total_sales' => $p->total_sales,
                ])
                ->filter(fn($item) => $item->quantity > 0)
                ->sortByDesc($viewType === 'units' ? 'quantity' : 'total_sales')->values();

            return [
                'code' => $first->client_code,
                'name' => $first->client_name,
                'class' => $first->client_class,
                'total_sales' => $clientSales->sum(fn($s) => $s->signedAmount('total_sales') / ((float) $s->exchange_rate ?: 1)),
                'total_qty' => $clientSales->reject(fn($s) => Sale::isDiscountDescription($s->product_description))->sum('quantity'),
                'items' => $groupedItems
            ];
        })->sortByDesc($viewType === 'units' ? 'total_qty' : 'total_sales')->values();

        // 8. Agrupar ventas por Producto (para gráfica de productos top, respetando filtros de cliente, clase y producto si existen)
        $productQuery = Sale::query();
        $this->applyPeriodFilter($productQuery, $selectedMonthVal, $selectedYearOnly);
        if ($selectedClient) {
            $productQuery->where('client_code', $selectedClient);
        }
        if ($selectedClass) {
            $productQuery->where('client_class', $selectedClass);
        }
        $applyProductFilter($productQuery);
        $allProducts = $this->clusterProducts(
            $productQuery
                ->select('product_code', 'product_description')
                ->selectRaw('SUM(' . Sale::signedAmountSql('total_sales') . ' / COALESCE(NULLIF(exchange_rate, 0), 1)) as usd')
                ->selectRaw('SUM(' . Sale::unitsExcludingDiscountsSql() . ') as qty')
                ->selectRaw('NULL as client_code')
                ->selectRaw('MAX(report_date) as last_date')
                ->groupBy('product_code', 'product_description')
                ->get()
        )
            ->sortByDesc($viewType === 'units' ? 'total_qty' : 'total_sales')
            ->values();
        $salesByProduct = $allProducts->take(15)->values();

        // Separate query for Costo Promedio chart — always ordered by total_sales, independent of viewType
        $avgCostProductQuery = Sale::query();
        $this->applyPeriodFilter($avgCostProductQuery, $selectedMonthVal, $selectedYearOnly);
        if ($selectedClient) {
            $avgCostProductQuery->where('client_code', $selectedClient);
        }
        if ($selectedClass) {
            $avgCostProductQuery->where('client_class', $selectedClass);
        }
        $applyProductFilter($avgCostProductQuery);
        $salesByProductForAvgCost = $this->clusterProducts(
            $avgCostProductQuery
                ->select('product_code', 'product_description')
                ->selectRaw('SUM(' . Sale::signedAmountSql('total_sales') . ' / COALESCE(NULLIF(exchange_rate, 0), 1)) as usd')
                ->selectRaw('SUM(' . Sale::unitsExcludingDiscountsSql() . ') as qty')
                ->selectRaw('NULL as client_code')
                ->selectRaw('MAX(report_date) as last_date')
                ->groupBy('product_code', 'product_description')
                ->get()
        )
            ->filter(fn ($p) => $p->total_qty > 0)
            ->sortByDesc('total_qty')
            ->values();

        // 9. Calcular tendencia mensual de ventas para el gráfico de línea (respetando filtros de cliente, clase y producto si existen)
        $monthDateFormat = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-01', report_date)"
            : "DATE_FORMAT(report_date, '%Y-%m-01')";

        $trendQuery = Sale::select(
            DB::raw("$monthDateFormat as month_date"),
            DB::raw('SUM(' . Sale::signedAmountSql('total_sales') . ' / COALESCE(NULLIF(exchange_rate, 0), 1)) as total_sales'),
            DB::raw('SUM(' . Sale::unitsExcludingDiscountsSql() . ') as total_qty')
        );
        $this->applyPeriodFilter($trendQuery, $selectedMonthVal, $selectedYearOnly);
        if ($selectedClient) {
            $trendQuery->where('client_code', $selectedClient);
        }
        if ($selectedClass) {
            $trendQuery->where('client_class', $selectedClass);
        }
        $applyProductFilter($trendQuery);
        $monthlyTrend = $trendQuery->groupBy('month_date')
            ->orderBy('month_date', 'asc')
            ->get()
            ->map(function ($item) {
                $carbon = Carbon::parse($item->month_date);
                return [
                    'label' => $this->getSpanishMonthName($carbon->month) . ' ' . $carbon->year,
                    'total_sales' => (float) $item->total_sales,
                    'total_qty' => (float) $item->total_qty
                ];
            });

        // 9b. Comparación anual: año del filtro actual (o el más reciente) vs otro año
        $yearExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', report_date) AS INTEGER)"
            : "YEAR(report_date)";
        $monthNumExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', report_date) AS INTEGER)"
            : "MONTH(report_date)";

        $availableYears = $availableDates
            ->map(fn($d) => Carbon::parse($d)->year)
            ->unique()->sortDesc()->values();

        $yearA = $selectedYearOnly
            ?? ($selectedMonthVal ? Carbon::parse($selectedMonthVal)->year : null)
            ?? $availableYears->first();

        $compareYearInput = (int) $request->input('compare_year');
        $yearB = ($compareYearInput && $compareYearInput !== $yearA)
            ? $compareYearInput
            : ($yearA ? $yearA - 1 : null);

        // Tercer año opcional (debe ser distinto a los otros dos)
        $compareYearCInput = (int) $request->input('compare_year_c');
        $yearC = ($compareYearCInput && $compareYearCInput !== $yearA && $compareYearCInput !== $yearB)
            ? $compareYearCInput
            : null;

        // Producto propio de la comparación; si no se indica, hereda el filtro global
        $compareProduct = trim((string) $request->input('compare_product', ''));

        // Etiqueta: descripción si es un solo producto, "N productos" si son varios
        $compareProductCodes = array_values(array_filter(array_map('trim', explode(',', $compareProduct))));
        $compareProductLabel = null;
        if ($compareProduct) {
            $compareProductLabel = Sale::where('product_code', $compareProductCodes[0] ?? $compareProduct)->value('product_description') ?: $compareProduct;
        } elseif (count($selectedProducts) === 1) {
            $firstCode = $selectedProductCodes[0] ?? $selectedProducts[0];
            $compareProductLabel = Sale::where('product_code', $firstCode)->value('product_description') ?: $selectedProducts[0];
        } elseif (count($selectedProducts) > 1) {
            $compareProductLabel = count($selectedProducts) . ' productos';
        }

        $yearComparison = null;
        if ($yearA && $yearB) {
            $compareYears = array_values(array_filter([$yearA, $yearB, $yearC]));
            $placeholders = implode(', ', array_fill(0, count($compareYears), '?'));

            $yearQuery = Sale::select(
                DB::raw("$yearExpr as y"),
                DB::raw("$monthNumExpr as m"),
                DB::raw('SUM(' . Sale::signedAmountSql('total_sales') . ' / COALESCE(NULLIF(exchange_rate, 0), 1)) as total_sales'),
                DB::raw('SUM(' . Sale::unitsExcludingDiscountsSql() . ') as total_qty')
            )->whereRaw("$yearExpr IN ($placeholders)", $compareYears);

            // Respeta los filtros de cliente, clase y producto
            if ($selectedClient) {
                $yearQuery->where('client_code', $selectedClient);
            }
            if ($selectedClass) {
                $yearQuery->where('client_class', $selectedClass);
            }
            if ($compareProduct) {
                $yearQuery->where(function ($q) use ($compareProduct, $compareProductCodes) {
                    if ($compareProductCodes) {
                        $q->whereIn('product_code', $compareProductCodes);
                    }
                    $q->orWhere('product_description', 'like', '%' . $compareProduct . '%');
                });
            } else {
                $applyProductFilter($yearQuery);
            }

            $byMonth = $yearQuery->groupBy('y', 'm')->get()
                ->keyBy(fn($r) => (int) $r->y . '-' . (int) $r->m);

            $series = [];
            foreach ($compareYears as $y) {
                $unitsByMonth = [];
                $salesByMonth = [];
                for ($m = 1; $m <= 12; $m++) {
                    $row = $byMonth->get("$y-$m");
                    $unitsByMonth[] = (float) ($row->total_qty ?? 0);
                    $salesByMonth[] = round((float) ($row->total_sales ?? 0), 2);
                }
                $series[] = [
                    'year' => $y,
                    'units' => $unitsByMonth,
                    'sales' => $salesByMonth,
                    'total_units' => array_sum($unitsByMonth),
                    'total_sales' => array_sum($salesByMonth),
                ];
            }

            // Deltas de cada año respecto al año principal (A)
            $base = $series[0];
            foreach ($series as $i => &$s) {
                $s['delta_units'] = $i > 0 && $s['total_units'] != 0 ? (($base['total_units'] - $s['total_units']) / $s['total_units']) * 100 : null;
                $s['delta_sales'] = $i > 0 && $s['total_sales'] != 0 ? (($base['total_sales'] - $s['total_sales']) / $s['total_sales']) * 100 : null;
            }
            unset($s);

            $yearComparison = [
                'year_a' => $yearA,
                'year_b' => $yearB,
                'year_c' => $yearC,
                'product' => $compareProductLabel,
                'product_label' => $compareProductLabel,
                'years' => $series,
                'a' => ['units' => $series[0]['units'], 'sales' => $series[0]['sales']],
                'b' => ['units' => $series[1]['units'], 'sales' => $series[1]['sales']],
                'totals' => [
                    'a_units' => $series[0]['total_units'],
                    'b_units' => $series[1]['total_units'],
                    'a_sales' => $series[0]['total_sales'],
                    'b_sales' => $series[1]['total_sales'],
                    'delta_units' => $series[1]['delta_units'],
                    'delta_sales' => $series[1]['delta_sales'],
                ],
            ];
        }

        // 10. Obtener lista de clientes para el filtro (respetando la clase seleccionada si existe)
        $clientsQuery = Sale::query();
        $this->applyPeriodFilter($clientsQuery, $selectedMonthVal, $selectedYearOnly);
        if ($selectedClass) {
            $clientsQuery->where('client_class', $selectedClass);
        }
        $clientsList = $clientsQuery->select('client_code', 'client_name')
            ->distinct()
            ->orderBy('client_name')
            ->get()
            ->map(function ($client) {
                return [
                    'code' => $client->client_code,
                    'name' => $client->client_name
                ];
            });

        // 11. Obtener lista de clases únicas para el selector de filtros
        $classesQuery = Sale::query();
        $this->applyPeriodFilter($classesQuery, $selectedMonthVal, $selectedYearOnly);
        $classesList = $classesQuery
            ->whereNotNull('client_class')
            ->where('client_class', '!=', '')
            ->select('client_class')
            ->distinct()
            ->orderBy('client_class')
            ->pluck('client_class');

        return view('dashboard', [
            'months' => $months,
            'selectedMonthVal' => $selectedMonthVal,
            'selectedYearOnly' => $selectedYearOnly,
            'filterMonth' => $filterMonth,
            'filterYear' => $filterYear,
            'selectedMonthLabel' => $selectedMonthLabel,
            'selectedClient' => $selectedClient,
            'selectedClass' => $selectedClass,
            'selectedProduct' => $selectedProduct,
            'selectedProducts' => $selectedProducts,
            'selectedProductCodes' => $selectedProductCodes,
            'viewType' => $viewType,
            'kpis' => $kpis,
            'salesByClass' => $salesByClass,
            'salesByClient' => $salesByClient,
            'salesByProduct' => $salesByProduct,
            'allProducts' => $allProducts,
            'salesByProductForAvgCost' => $salesByProductForAvgCost,
            'monthlyTrend' => $monthlyTrend,
            'availableYears' => $availableYears,
            'yearComparison' => $yearComparison,
            'clientsList' => $clientsList,
            'classesList' => $classesList,
            'productsList' => $this->clusterProducts(
                Sale::whereRaw('NOT (' . Sale::discountDescriptionSql() . ')')
                    ->select('product_code', 'product_description')
                    ->selectRaw('NULL as client_code')
                    ->selectRaw('0 as qty')
                    ->selectRaw('0 as usd')
                    ->selectRaw('NULL as last_date')
                    ->groupBy('product_code', 'product_description')
                    ->get()
            )->sortBy('product_description', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'summary' => $summary,
            'hasData' => $sales->isNotEmpty(),
        ]);
    }

    /**
     * Apply the period filter to a query: exact month, whole year, or none.
     */
    private function applyPeriodFilter($query, ?string $monthVal, ?int $year): void
    {
        if ($monthVal) {
            $query->whereDate('report_date', $monthVal);
        } elseif ($year) {
            $query->whereYear('report_date', $year);
        }
    }

    /**
     * Resolve the selected period from the request.
     * Returns [monthVal 'Y-m-d'|null, yearOnly int|null].
     */
    private function resolvePeriod(Request $request, $availableDates): array
    {
        if ($request->hasAny(['filter_month', 'filter_year'])) {
            // Filtro Mes + Año: ambos => mes exacto, solo año => año completo,
            // ambos vacíos => todos los meses
            $filterMonthNum = (int) $request->input('filter_month');
            $filterYearNum = (int) $request->input('filter_year');
            if ($filterYearNum && $filterMonthNum >= 1 && $filterMonthNum <= 12) {
                return [sprintf('%04d-%02d-01', $filterYearNum, $filterMonthNum), null];
            }
            if ($filterYearNum) {
                return [null, $filterYearNum];
            }
            return [null, null];
        }
        if ($request->has('month')) {
            return [$request->input('month') ?: null, null]; // "" => "Todos los meses"
        }
        if ($availableDates->isNotEmpty()) {
            // Por defecto en la primera carga, mostramos el último mes disponible
            return [$availableDates->first()->format('Y-m-d'), null];
        }
        return [null, null];
    }

    /**
     * Handle the upload and import of the Excel/CSV sales report.
     */
    public function import(Request $request)
    {
        $request->validate([
            'report_file' => 'required|file|max:10240',
            'exchange_rate' => 'required|numeric|gt:0',
        ]);

        $exchangeRate = (float) $request->input('exchange_rate');
        $file = $request->file('report_file');
        
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'html'])) {
            return back()->withErrors(['report_file' => 'El archivo debe tener una extensión válida: xlsx, xls, csv, txt, html.']);
        }

        $filePath = $file->getRealPath();

        try {
            $parsed = $this->parseReportFile($filePath);
            $reportDate = $parsed['report_date'];
            $salesToInsert = array_map(function ($row) use ($exchangeRate, $reportDate) {
                $row['report_date'] = $reportDate;
                $row['exchange_rate'] = $exchangeRate;
                $row['created_at'] = now();
                $row['updated_at'] = now();
                return $row;
            }, $parsed['rows']);

            if (count($salesToInsert) > 0) {
                // Iniciar transacción de base de datos
                DB::transaction(function () use ($reportDate, $salesToInsert) {
                    // Evitar duplicación de reportes para el mismo mes
                    Sale::whereDate('report_date', $reportDate)->delete();

                    // Insertar registros en lotes de 500 para evitar límites del driver
                    $chunks = array_chunk($salesToInsert, 500);
                    foreach ($chunks as $chunk) {
                        Sale::insert($chunk);
                    }
                });

                $carbonDate = Carbon::parse($reportDate);
                $monthLabel = $this->getSpanishMonthName($carbonDate->month) . ' ' . $carbonDate->year;

                return back()->with('success', "Se importaron correctamente " . count($salesToInsert) . " registros de venta correspondientes a {$monthLabel}.");
            } else {
                return back()->withErrors(['report_file' => 'No se encontraron registros de ventas procesables en el archivo. Verifica el formato.']);
            }

        } catch (\Exception $e) {
            return back()->withErrors(['report_file' => 'Error al procesar el archivo: ' . $e->getMessage()]);
        }
    }

    /**
     * Parse a sales report file (Excel/CSV/txt/html) into normalized rows.
     * Returns ['report_date' => 'Y-m-d', 'rows' => [...]].
     */
    private function parseReportFile(string $filePath): array
    {
        // Cargar el archivo usando PhpSpreadsheet (detecta automáticamente el formato)
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        $reportDate = null;
        $salesToInsert = [];

        // Mapeo inicial por defecto
        $colMap = [
            'code' => 'A',
            'desc' => 'B',
            'qty' => 'C',
            'sales' => 'D',
            'cost' => 'E',
            'utility' => 'F',
            'utility_percent' => 'G',
        ];

        $currentClientCode = null;
        $currentClientName = null;
        $currentClientClass = null;
        $isNextRowClientData = false;

        // 1. Primera pasada para buscar la fecha del reporte
        foreach ($rows as $row) {
            $rowText = implode(' ', array_filter(array_map('strval', $row)));
            // Intentar buscar "Reporte de operaciones desde DD/MM/YYYY Hasta DD/MM/YYYY"
            if (preg_match('/desde\s+(\d{2})\/(\d{2})\/(\d{4})\s+Hasta\s+(\d{2})\/(\d{2})\/(\d{4})/i', $rowText, $matches)) {
                // Usar el mes y año de la fecha de inicio del reporte
                $day = $matches[1];
                $month = $matches[2];
                $year = $matches[3];
                $reportDate = "{$year}-{$month}-01";
                break;
            }
        }

        // Si no se encuentra en el formato largo, buscar cualquier patrón de fechas en filas de cabecera
        if (!$reportDate) {
            foreach ($rows as $row) {
                foreach ($row as $val) {
                    if (is_string($val) && preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $val, $matches)) {
                        $reportDate = "{$matches[3]}-{$matches[2]}-01";
                        break 2;
                    }
                }
            }
        }

        // Si sigue sin fecha, asignar el primer día del mes actual
        if (!$reportDate) {
            $reportDate = now()->startOfMonth()->format('Y-m-d');
        }

        // 2. Segunda pasada para procesar los clientes y sus productos
        foreach ($rows as $row) {
            $rowText = implode(' ', array_filter(array_map('strval', $row)));

            // Detectar indicador de cliente
            if (str_contains($rowText, 'Datos del Cliente') && str_contains($rowText, 'Clase')) {
                $isNextRowClientData = true;
                continue;
            }

            if ($isNextRowClientData) {
                $nonEmptyCells = [];
                foreach ($row as $cell) {
                    $val = trim((string)$cell);
                    if ($val !== '') {
                        $nonEmptyCells[] = $val;
                    }
                }
                if (count($nonEmptyCells) >= 2) {
                    $currentClientCode = $nonEmptyCells[0];
                    $currentClientName = $nonEmptyCells[1];
                    $currentClientClass = $nonEmptyCells[2] ?? 'GENERAL';
                }
                $isNextRowClientData = false;
                continue;
            }

            // Detectar cabecera de tabla de productos para re-mapear columnas si es necesario
            if (str_contains($rowText, 'Código') && str_contains($rowText, 'Descripción') && str_contains($rowText, 'Cantidad')) {
                foreach ($row as $colLetter => $cellValue) {
                    $val = strtolower(trim((string)$cellValue));
                    if (str_contains($val, 'código') || str_contains($val, 'codigo')) {
                        $colMap['code'] = $colLetter;
                    } elseif (str_contains($val, 'descripción') || str_contains($val, 'descripcion')) {
                        $colMap['desc'] = $colLetter;
                    } elseif (str_contains($val, 'cantidad')) {
                        $colMap['qty'] = $colLetter;
                    } elseif (str_contains($val, 'total ventas') || (str_contains($val, 'total') && str_contains($val, 'venta'))) {
                        $colMap['sales'] = $colLetter;
                    } elseif (str_contains($val, 'total costo') || (str_contains($val, 'total') && str_contains($val, 'costo'))) {
                        $colMap['cost'] = $colLetter;
                    } elseif (str_contains($val, 'total utilidad') || (str_contains($val, 'total') && str_contains($val, 'utilidad'))) {
                        $colMap['utility'] = $colLetter;
                    } elseif (str_contains($val, '% utilidad')) {
                        $colMap['utility_percent'] = $colLetter;
                    }
                }
                continue;
            }

            // Si tenemos un cliente activo, procesar filas de productos
            if ($currentClientCode !== null) {
                $prodCode = trim((string)($row[$colMap['code'] ?? 'A'] ?? ''));

                // Ignorar cabeceras, totales de cliente, páginas o metadatos
                if (empty($prodCode) ||
                    str_contains(strtolower($prodCode), 'código') ||
                    str_contains(strtolower($prodCode), 'codigo') ||
                    str_contains(strtolower($prodCode), 'total') ||
                    str_contains(strtolower($prodCode), 'datos') ||
                    str_contains(strtolower($prodCode), 'snc pharma') ||
                    str_contains(strtolower($prodCode), 'página') ||
                    str_contains(strtolower($prodCode), 'pagina') ||
                    str_contains(strtolower($prodCode), 'av.') ||
                    str_contains(strtolower($prodCode), 'reporte') ||
                    str_contains(strtolower($prodCode), 'clase')) {
                    continue;
                }

                $prodDesc = trim((string)($row[$colMap['desc'] ?? 'B'] ?? ''));

                // Filas reales siempre tienen descripción; sin ella es ruido
                // de encabezados de página (RIF de la empresa, títulos, etc.)
                if ($prodDesc === '') {
                    continue;
                }

                $qtyVal = $row[$colMap['qty'] ?? 'C'] ?? '0';
                $salesVal = $row[$colMap['sales'] ?? 'D'] ?? '0';
                $costVal = $row[$colMap['cost'] ?? 'E'] ?? '0';
                $utilityVal = $row[$colMap['utility'] ?? 'F'] ?? '0';
                $utilPctVal = $row[$colMap['utility_percent'] ?? 'G'] ?? '0';

                // Limpieza e interpretación de números
                $qty = (int) str_replace(['.', ',', ' ', '-'], '', (string)$qtyVal);
                // Si el valor original tenía signo negativo "--" o "-"
                if (str_starts_with(trim((string)$qtyVal), '--') || str_starts_with(trim((string)$qtyVal), '-')) {
                    $qty = -$qty;
                }

                $totalSales = $this->cleanAmount($salesVal);
                $totalCost = $this->cleanAmount($costVal);
                $totalUtility = $this->cleanAmount($utilityVal);
                $utilityPct = $this->cleanAmount($utilPctVal);

                // Si el costo viene vacío, calcularlo
                if ($totalCost == 0.0 && $totalSales != 0.0 && $totalUtility != 0.0) {
                    $totalCost = $totalSales - $totalUtility;
                }

                $salesToInsert[] = [
                    'client_code' => $currentClientCode,
                    'client_name' => $currentClientName,
                    'client_class' => $currentClientClass,
                    'product_code' => $prodCode,
                    'product_description' => $prodDesc,
                    'quantity' => $qty,
                    'total_sales' => $totalSales,
                    'total_cost' => $totalCost,
                    'total_utility' => $totalUtility,
                    'utility_percentage' => $utilityPct,
                ];
            }
        }

        return ['report_date' => $reportDate, 'rows' => $salesToInsert];
    }

    /**
     * Handle the upload and import of the improvised sales report
     * (Código, Productos, Clase Terapéutica, Cliente, Clase, Mes, Año,
     * Unidades, Valores, Tasa Valor USD).
     *
     * Rows are flagged with is_improvised so re-importing only replaces
     * improvised data and never touches the regular report data.
     */
    public function importSimple(Request $request)
    {
        $request->validate([
            'report_file' => 'required|file|max:10240',
        ]);

        $file = $request->file('report_file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'html'])) {
            return back()->withErrors(['report_file' => 'El archivo debe tener una extensión válida: xlsx, xls, csv, txt, html.']);
        }

        try {
            $rows = $this->parseSimpleReportFile($file->getRealPath());
        } catch (\Exception $e) {
            return back()->withErrors(['report_file' => 'Error al procesar el archivo: ' . $e->getMessage()]);
        }

        if (count($rows) === 0) {
            return back()->withErrors(['report_file' => 'No se encontraron registros de ventas procesables en el archivo. Verifica el formato.']);
        }

        $reportDates = array_values(array_unique(array_column($rows, 'report_date')));

        DB::transaction(function () use ($reportDates, $rows) {
            // Solo reemplaza filas improvisadas de los meses incluidos;
            // la data importada con el otro formato no se toca.
            Sale::whereIn('report_date', $reportDates)
                ->where('is_improvised', true)
                ->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                Sale::insert($chunk);
            }
        });

        $monthLabels = collect($reportDates)
            ->map(fn($d) => $this->getSpanishMonthName(Carbon::parse($d)->month) . ' ' . Carbon::parse($d)->year)
            ->implode(', ');

        return back()->with('success', "Se importaron correctamente " . count($rows) . " registros improvisados ({$monthLabels}).");
    }

    /**
     * Parse the improvised report file into normalized sale rows.
     * Columns are mapped by header name; each row carries its own
     * Mes/Año so the file may span multiple months.
     */
    private function parseSimpleReportFile(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        $colMap = null;
        $salesToInsert = [];

        foreach ($rows as $row) {
            // 1. Detectar la fila de cabecera y mapear columnas por nombre
            if ($colMap === null) {
                $map = [];
                foreach ($row as $colLetter => $cellValue) {
                    $val = mb_strtolower(trim((string)$cellValue));
                    if (str_contains($val, 'código') || str_contains($val, 'codigo')) {
                        $map['code'] = $colLetter;
                    } elseif (str_contains($val, 'producto')) {
                        $map['desc'] = $colLetter;
                    } elseif (str_contains($val, 'cliente')) {
                        $map['client'] = $colLetter;
                    } elseif (str_contains($val, 'clase') && !str_contains($val, 'terap')) {
                        $map['class'] = $colLetter;
                    } elseif (str_contains($val, 'tasa') || str_contains($val, 'usd')) {
                        $map['rate'] = $colLetter;
                    } elseif (str_contains($val, 'valor')) {
                        $map['sales'] = $colLetter;
                    } elseif (str_contains($val, 'unidad')) {
                        $map['qty'] = $colLetter;
                    } elseif (str_contains($val, 'mes')) {
                        $map['month'] = $colLetter;
                    } elseif (str_contains($val, 'año') || str_contains($val, 'ano')) {
                        $map['year'] = $colLetter;
                    }
                }
                if (isset($map['code'], $map['qty'], $map['sales'], $map['year'])) {
                    $colMap = $map;
                }
                continue;
            }

            // 2. Procesar filas de datos
            $prodCode = trim((string)($row[$colMap['code']] ?? ''));
            if ($prodCode === '' ||
                str_contains(strtolower($prodCode), 'código') ||
                str_contains(strtolower($prodCode), 'codigo') ||
                str_contains(strtolower($prodCode), 'total')) {
                continue;
            }

            $clientName = trim((string)($row[$colMap['client'] ?? null] ?? ''));
            $clientClass = trim((string)($row[$colMap['class'] ?? null] ?? '')) ?: 'GENERAL';
            $year = (int) $this->cleanAmount($row[$colMap['year'] ?? null] ?? 0);
            $month = $this->parseMonthValue($row[$colMap['month'] ?? null] ?? '');
            if ($year < 1990 || $year > 2100) {
                continue;
            }

            $qty = (int) round($this->cleanAmount($row[$colMap['qty']] ?? 0));
            $totalSales = $this->cleanAmount($row[$colMap['sales']] ?? 0);
            $rate = $this->cleanAmount($row[$colMap['rate'] ?? null] ?? 0);

            $salesToInsert[] = [
                'report_date' => sprintf('%04d-%02d-01', $year, $month),
                'exchange_rate' => $rate > 0 ? $rate : 0,
                'client_code' => $clientName !== '' ? $clientName : 'SIN-CLIENTE',
                'client_name' => $clientName !== '' ? $clientName : 'SIN-CLIENTE',
                'client_class' => $clientClass,
                'product_code' => $prodCode,
                'product_description' => trim((string)($row[$colMap['desc'] ?? null] ?? '')),
                'quantity' => $qty,
                'total_sales' => $totalSales,
                'total_cost' => 0,
                'total_utility' => 0,
                'utility_percentage' => 0,
                'is_improvised' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        return $salesToInsert;
    }

    /**
     * Interpret the "Mes" cell of the improvised report: month number
     * (1-12), month name in Spanish, or 1 as fallback.
     */
    private function parseMonthValue($val): int
    {
        $val = trim((string)$val);
        if (is_numeric($val)) {
            $n = (int) $val;
            return ($n >= 1 && $n <= 12) ? $n : 1;
        }

        $names = [
            'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4,
            'mayo' => 5, 'junio' => 6, 'julio' => 7, 'agosto' => 8,
            'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10,
            'noviembre' => 11, 'diciembre' => 12,
        ];
        $lower = mb_strtolower($val);
        foreach ($names as $name => $num) {
            if (str_starts_with($lower, substr($name, 0, 3))) {
                return $num;
            }
        }

        return 1;
    }

    /**
     * Import a TXT devolutions/discounts report. Only discount rows
     * (negative values or discount keywords) of the month are replaced;
     * regular sales are left untouched.
     */
    public function importDiscounts(Request $request)
    {
        $request->validate([
            'report_file' => 'required|file|max:10240',
        ]);

        $file = $request->file('report_file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['txt', 'csv'])) {
            return back()->withErrors(['report_file' => 'El archivo de descuentos debe ser .txt o .csv.']);
        }

        try {
            $parsed = $this->parseDiscountReportFile($file->getRealPath());
        } catch (\Exception $e) {
            return back()->withErrors(['report_file' => 'Error al procesar el archivo: ' . $e->getMessage()]);
        }

        if (!$parsed['report_date']) {
            return back()->withErrors(['report_file' => 'No se pudo detectar el mes del reporte en el archivo.']);
        }

        if (count($parsed['rows']) === 0) {
            return back()->withErrors(['report_file' => 'No se encontraron descuentos (valores negativos) en el archivo.']);
        }

        $reportDate = $parsed['report_date'];
        $rows = $parsed['rows'];

        // Heredar tasa de cambio y clase de cliente de la data ya cargada del mes
        $monthRate = Sale::whereDate('report_date', $reportDate)
            ->where('exchange_rate', '>', 0)
            ->value('exchange_rate') ?: 0;

        $clientCodes = collect($rows)->pluck('client_code')->unique()->filter()->values();
        $classMap = Sale::whereIn('client_code', $clientCodes)
            ->whereNotNull('client_class')->where('client_class', '!=', '')
            ->pluck('client_class', 'client_code');

        foreach ($rows as &$row) {
            $row['exchange_rate'] = $monthRate;
            $row['client_class'] = $classMap->get($row['client_code']) ?: 'GENERAL';
            $row['created_at'] = now();
            $row['updated_at'] = now();
        }
        unset($row);

        DB::transaction(function () use ($reportDate, $rows) {
            // Reemplaza SOLO las filas de descuento del mes; ventas normales intactas
            Sale::whereDate('report_date', $reportDate)
                ->whereRaw(Sale::discountConditionsSql())
                ->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                Sale::insert($chunk);
            }
        });

        $carbonDate = Carbon::parse($reportDate);
        $monthLabel = $this->getSpanishMonthName($carbonDate->month) . ' ' . $carbonDate->year;

        $message = "Se importaron " . count($rows) . " descuento(s) para {$monthLabel}, reemplazando los existentes.";
        if ($parsed['unmatched'] > 0) {
            $message .= " ({$parsed['unmatched']} bloque(s) sin cliente identificado)";
        }

        return back()->with('success', $message);
    }

    /**
     * Handle the upload of invoice files (FACTURA - FORMATO) and add their
     * products to the existing data. Re-uploading the same invoice number
     * replaces only that invoice's rows; all other data is untouched.
     */
    public function importInvoices(Request $request)
    {
        $request->validate([
            'report_files'   => 'required|array|min:1',
            'report_files.*' => 'file|max:10240',
        ]);

        $invoices = [];
        $fileErrors = [];

        foreach ($request->file('report_files') as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, ['xlsx', 'xls'])) {
                $fileErrors[] = $file->getClientOriginalName() . ': el archivo debe ser .xlsx o .xls.';
                continue;
            }
            try {
                $parsed = $this->parseInvoiceFile($file->getRealPath(), $file->getClientOriginalName());
                $invoices = array_merge($invoices, $parsed);
            } catch (\Exception $e) {
                $fileErrors[] = $file->getClientOriginalName() . ': ' . $e->getMessage();
            }
        }

        if (count($invoices) === 0) {
            $msg = 'No se encontraron facturas procesables en los archivos.';
            if ($fileErrors) $msg .= ' ' . implode(' ', $fileErrors);
            return back()->withErrors(['report_files' => $msg]);
        }

        // Heredar clase de cliente y tasa del mes de la data ya cargada
        $clientCodes = collect($invoices)->pluck('client_code')->unique()->filter()->values();
        $classMap = Sale::whereIn('client_code', $clientCodes)
            ->whereNotNull('client_class')->where('client_class', '!=', '')
            ->pluck('client_class', 'client_code');
        $nameMap = Sale::whereIn('client_code', $clientCodes)
            ->whereNotNull('client_name')->where('client_name', '!=', '')
            ->pluck('client_name', 'client_code');
        $rateDates = collect($invoices)->pluck('report_date')->unique()->values();
        $rateMap = Sale::where(function ($q) use ($rateDates) {
                foreach ($rateDates as $d) {
                    $q->orWhereDate('report_date', $d);
                }
            })
            ->where('exchange_rate', '>', 0)
            ->get(['report_date', 'exchange_rate'])
            ->mapWithKeys(fn($s) => [$s->report_date->format('Y-m-d') => (float) $s->exchange_rate]);

        $rowCount = 0;
        DB::transaction(function () use ($invoices, $classMap, $nameMap, $rateMap, &$rowCount) {
            foreach ($invoices as $inv) {
                // Re-subir la misma factura reemplaza solo sus filas
                Sale::whereDate('report_date', $inv['report_date'])
                    ->where('invoice_number', $inv['invoice_number'])
                    ->delete();

                $rate = $rateMap->get($inv['report_date']) ?: 0;
                $clientClass = $classMap->get($inv['client_code']) ?: 'GENERAL';
                $clientName = $nameMap->get($inv['client_code']) ?: $inv['client_name'];

                foreach ($inv['rows'] as $r) {
                    $totalCost = $r['total_sales'] * 0.15;
                    $totalUtility = $r['total_sales'] - $totalCost;
                    Sale::create([
                        'report_date'        => $inv['report_date'],
                        'exchange_rate'      => $rate,
                        'client_code'        => $inv['client_code'],
                        'client_name'        => $clientName,
                        'client_class'       => $clientClass,
                        'product_code'       => $r['product_code'],
                        'product_description'=> $r['product_description'],
                        'quantity'           => $r['quantity'],
                        'total_sales'        => $r['total_sales'],
                        'total_cost'         => $totalCost,
                        'total_utility'      => $totalUtility,
                        'utility_percentage' => $r['total_sales'] > 0 ? ($totalUtility / $r['total_sales']) * 100 : 0,
                        'is_manual'          => true,
                        'invoice_number'     => $inv['invoice_number'],
                    ]);
                    $rowCount++;
                }
            }
        });

        $months = collect($invoices)->pluck('report_date')->unique()
            ->map(fn($d) => $this->getSpanishMonthName(Carbon::parse($d)->month) . ' ' . Carbon::parse($d)->year)
            ->implode(', ');

        $message = "Se importaron " . count($invoices) . " factura(s) con {$rowCount} producto(s), sumados a {$months}.";
        if ($fileErrors) $message .= ' Advertencias: ' . implode(' ', $fileErrors);

        return back()->with('success', $message);
    }

    /**
     * Parse a "FACTURA - FORMATO" Excel file. Each sheet that contains a
     * product table produces one invoice with: client (CLIENTE:/R.I.F.:),
     * emission date (FECHA EMISIÓN), invoice number (FACTURA #) and the
     * product rows (Código, Descripción, Cant., Total Bs.).
     */
    private function parseInvoiceFile(string $filePath, string $fileName): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $invoices = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $rows = $sheet->toArray(null, true, true, true);
            $clientName = null;
            $clientRif = null;
            $emissionDate = null;
            $invoiceNumber = null;
            $inProducts = false;
            $items = [];

            foreach ($rows as $row) {
                // toArray con referencias de celda: claves 'A', 'B', 'C'...
                $a = trim((string)($row['A'] ?? ''));
                $b = trim((string)($row['B'] ?? ''));
                $o = trim((string)($row['O'] ?? ''));

                if ($clientName === null && stripos($a, 'CLIENTE') !== false) {
                    $clientName = trim((string)($row['D'] ?? ''));
                }
                if ($clientRif === null && (stripos($a, 'R.I.F') !== false || stripos($a, 'RIF:') !== false)) {
                    $clientRif = trim((string)($row['D'] ?? ''));
                }
                if ($emissionDate === null && stripos($o, 'FECHA EMISI') !== false) {
                    $emissionDate = $this->parseInvoiceDate($row['T'] ?? null);
                }
                if ($invoiceNumber === null && stripos($o, 'FACTURA') !== false) {
                    $num = '';
                    foreach (range('P', 'Z') as $col) {
                        $num .= preg_replace('/\s+/', '', (string)($row[$col] ?? ''));
                    }
                    $invoiceNumber = $num !== '' ? $num : null;
                }

                // Encabezado de la tabla de productos: N° | Código | Descripción
                if (!$inProducts && (stripos($b, 'digo') !== false) && stripos((string)($row['E'] ?? ''), 'Descrip') !== false) {
                    $inProducts = true;
                    continue;
                }

                if ($inProducts) {
                    // Fin de la tabla: fila de montos
                    if (stripos($a, 'Monto') !== false || stripos($a, 'Total') !== false) {
                        break;
                    }
                    $code = $b;
                    $desc = trim((string)($row['E'] ?? ''));
                    $qty = $this->cleanAmount($row['P'] ?? 0);
                    $total = $this->cleanAmount($row['U'] ?? 0);
                    if ($code !== '' && $desc !== '' && ($qty != 0 || $total != 0)) {
                        $items[] = [
                            'product_code' => $code,
                            'product_description' => $desc,
                            'quantity' => (int) round($qty),
                            'total_sales' => $total,
                        ];
                    }
                }
            }

            if (count($items) === 0) {
                continue; // hoja sin productos (ej. portada vacía)
            }

            $clientCode = $clientRif ? preg_replace('/\D/', '', $clientRif) : '';
            if ($clientCode === '') {
                $clientCode = $clientName ?: 'SIN-CLIENTE';
            }
            $invoices[] = [
                'invoice_number' => $invoiceNumber ?: ($fileName . '-' . $sheet->getTitle()),
                'report_date' => $emissionDate ?: null,
                'client_code' => $clientCode,
                'client_name' => $clientName ?: 'SIN-CLIENTE',
                'rows' => $items,
            ];
        }

        // Sin fecha de emisión: derivar del mes actual del reporte o pedirla
        foreach ($invoices as &$inv) {
            if (!$inv['report_date']) {
                throw new \Exception('No se encontró la FECHA EMISIÓN en la factura ' . $inv['invoice_number'] . '.');
            }
        }

        return $invoices;
    }

    /**
     * Parse an invoice emission date like "09/11/2026" into "Y-m-01".
     */
    private function parseInvoiceDate($val): ?string
    {
        $val = trim((string)$val);
        if ($val === '') return null;
        foreach (['d/m/Y', 'd/m/y', 'Y-m-d'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $val);
                if ($d) return $d->startOfMonth()->format('Y-m-d');
            } catch (\Exception $e) {
                // try next format
            }
        }
        return null;
    }

    /**
     * Export ALL products of the selected period to Excel:
     * Código, Producto, Unidades y % de participación en unidades.
     * Respects the same filters as the dashboard.
     */
    public function exportProducts(Request $request)
    {
        $availableDates = Sale::select('report_date')
            ->distinct()
            ->orderBy('report_date', 'desc')
            ->pluck('report_date');

        [$selectedMonthVal, $selectedYearOnly] = $this->resolvePeriod($request, $availableDates);

        $selectedClient = $request->input('client');
        $selectedClass = $request->input('class');
        $selectedProducts = array_values(array_filter((array) $request->input('product', []), fn ($v) => trim((string) $v) !== ''));
        $selectedProductCodes = collect($selectedProducts)
            ->flatMap(fn ($v) => explode(',', (string) $v))
            ->map(fn ($v) => trim($v))->filter()->unique()->values()->all();

        $query = Sale::query();
        $this->applyPeriodFilter($query, $selectedMonthVal, $selectedYearOnly);

        if ($selectedClient) {
            $query->where('client_code', $selectedClient);
        }
        if ($selectedClass) {
            $query->where('client_class', $selectedClass);
        }
        if ($selectedProductCodes || $selectedProducts) {
            $query->where(function ($q) use ($selectedProductCodes, $selectedProducts) {
                if ($selectedProductCodes) {
                    $q->whereIn('product_code', $selectedProductCodes);
                }
                foreach ($selectedProducts as $p) {
                    $q->orWhere('product_description', 'like', '%' . $p . '%');
                }
            });
        }

        // Misma agrupación por descripción que las gráficas (clusterProducts)
        $products = $this->clusterProducts(
            $query
                ->select('product_code', 'product_description')
                ->selectRaw('SUM(' . Sale::unitsExcludingDiscountsSql() . ') as qty')
                ->selectRaw('SUM(' . Sale::signedAmountSql('total_sales') . ' / COALESCE(NULLIF(exchange_rate, 0), 1)) as usd')
                ->selectRaw('NULL as client_code')
                ->selectRaw('NULL as last_date')
                ->groupBy('product_code', 'product_description')
                ->get()
        )
            ->filter(fn ($p) => $p->total_qty > 0)
            ->sortByDesc('total_qty')
            ->values();

        $totalUnits = (float) $products->sum('total_qty');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Productos');

        $sheet->fromArray(['Producto', 'Unidades', 'Porcentaje'], null, 'A1');
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);

        $row = 2;
        foreach ($products as $p) {
            $sheet->setCellValue('A' . $row, $p->product_description);
            $sheet->setCellValue('B' . $row, (float) $p->total_qty);
            $sheet->setCellValue('C' . $row, $totalUnits > 0 ? ((float) $p->total_qty) / $totalUnits : 0);
            $sheet->getStyle('C' . $row)->getNumberFormat()->setFormatCode('0.00%');
            $row++;
        }

        foreach (['A', 'B', 'C'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        if ($selectedMonthVal) {
            $suffix = Carbon::parse($selectedMonthVal)->format('Y-m');
        } elseif ($selectedYearOnly) {
            $suffix = (string) $selectedYearOnly;
        } else {
            $suffix = 'todos';
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        }, "productos-{$suffix}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Parse the TXT devolutions report (CSV lines): each DEV transaction
     * carries the client, and each product block that follows a "Código"
     * header belongs to the transaction whose total matches the block total.
     */
    private function parseDiscountReportFile(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $lines = preg_split('/\r\n|\r|\n/', $raw);

        $reportDate = null;
        $transactions = [];
        $blocks = [];
        $currentRows = null;

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $fields = str_getcsv($line);
            $first = trim((string)($fields[0] ?? ''));
            $firstLower = mb_strtolower($first);

            // Fecha del reporte: "Desde el 1/1/2026 hasta el 31/1/2026"
            if (!$reportDate && preg_match('/Desde el\s+(\d{1,2})\/(\d{1,2})\/(\d{4})/i', $line, $m)) {
                $reportDate = sprintf('%04d-%02d-01', $m[3], $m[2]);
            }

            // Línea de transacción DEV: empieza con fecha dd/mm/yy
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{2}$/', $first) && count($fields) >= 7) {
                $clientField = trim((string)end($fields));
                $parts = preg_split('/\s+/', $clientField, 2);
                $transactions[] = [
                    'date' => $first,
                    'doc' => trim((string)($fields[1] ?? '')),
                    'amount' => $this->cleanAmount($fields[4] ?? '0'),
                    'client_code' => $parts[0] ?? $clientField,
                    'client_name' => $parts[1] ?? $clientField,
                    'used' => false,
                ];
                continue;
            }

            // Cabecera de tabla de productos
            if (str_contains($firstLower, 'código') || str_contains($firstLower, 'codigo')) {
                $currentRows = [];
                continue;
            }

            // Cierre de bloque: "Totales ....","-X" (pocas columnas).
            // Líneas "Totales...." de resumen general (muchas columnas) se ignoran
            // sin cerrar el bloque abierto.
            if (str_contains($firstLower, 'totales')) {
                if (count($fields) <= 3) {
                    if ($currentRows !== null) {
                        $blocks[] = [
                            'rows' => $currentRows,
                            'total' => $this->cleanAmount($fields[1] ?? '0'),
                        ];
                    }
                    $currentRows = null;
                }
                continue;
            }

            // Fila de producto dentro de un bloque: solo valores negativos (descuentos)
            if ($currentRows !== null && count($fields) >= 6) {
                $qty = $this->cleanAmount($fields[4] ?? '0');
                $total = $this->cleanAmount($fields[5] ?? '0');
                if ($qty < 0 || $total < 0) {
                    $currentRows[] = [
                        'product_code' => $first,
                        'product_description' => trim((string)($fields[1] ?? '')),
                        'quantity' => (int) round($qty),
                        'total_sales' => $total,
                    ];
                }
                continue;
            }
        }

        // Fallback: derivar el mes de la primera transacción si no hubo cabecera
        if (!$reportDate && !empty($transactions)) {
            try {
                $reportDate = Carbon::createFromFormat('d/m/y', $transactions[0]['date'])
                    ->startOfMonth()->format('Y-m-d');
            } catch (\Exception $e) {
                // reportDate stays null; caller validates
            }
        }

        // Emparejar bloques con transacciones (en orden, validando el monto)
        $sales = [];
        $unmatched = 0;
        $ti = 0;

        foreach ($blocks as $block) {
            $tx = null;

            // Siguiente transacción sin usar, si el monto coincide
            while (isset($transactions[$ti]) && $transactions[$ti]['used']) {
                $ti++;
            }
            if (isset($transactions[$ti])
                && abs(abs($transactions[$ti]['amount']) - abs($block['total'])) < 0.02) {
                $tx = $transactions[$ti];
                $transactions[$ti]['used'] = true;
            } else {
                // Fallback: buscar cualquier transacción sin usar con ese monto
                foreach ($transactions as $j => $t) {
                    if (!$t['used'] && abs(abs($t['amount']) - abs($block['total'])) < 0.02) {
                        $tx = $t;
                        $transactions[$j]['used'] = true;
                        break;
                    }
                }
            }

            if (!$tx) {
                $unmatched++;
                $tx = ['client_code' => 'DESCONOCIDO', 'client_name' => 'DESCONOCIDO'];
            }

            foreach ($block['rows'] as $r) {
                $sales[] = [
                    'report_date' => $reportDate,
                    'client_code' => $tx['client_code'],
                    'client_name' => $tx['client_name'],
                    'product_code' => $r['product_code'],
                    'product_description' => $r['product_description'],
                    'quantity' => $r['quantity'],
                    'total_sales' => $r['total_sales'],
                    'total_cost' => 0,
                    'total_utility' => 0,
                    'utility_percentage' => 0,
                ];
            }
        }

        return ['report_date' => $reportDate, 'rows' => $sales, 'unmatched' => $unmatched];
    }

    /**
     * Show the report comparison form.
     */
    public function showCompare()
    {
        return view('compare');
    }

    /**
     * Compare an uploaded report against the stored data for its month,
     * without importing anything.
     */
    public function compare(Request $request)
    {
        $request->validate([
            'report_file' => 'required|file|max:10240',
        ]);

        $file = $request->file('report_file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'html'])) {
            return back()->withErrors(['report_file' => 'El archivo debe tener una extensión válida: xlsx, xls, csv, txt, html.']);
        }

        try {
            $parsed = $this->parseReportFile($file->getRealPath());
        } catch (\Exception $e) {
            return back()->withErrors(['report_file' => 'Error al procesar el archivo: ' . $e->getMessage()]);
        }

        if (count($parsed['rows']) === 0) {
            return back()->withErrors(['report_file' => 'No se encontraron registros de ventas procesables en el archivo. Verifica el formato.']);
        }

        $reportDate = $parsed['report_date'];
        $carbonDate = Carbon::parse($reportDate);
        $monthLabel = $this->getSpanishMonthName($carbonDate->month) . ' ' . $carbonDate->year;

        $existing = Sale::whereDate('report_date', $reportDate)->get();

        // Agrupar ambas fuentes por cliente + producto
        $excelGroups = collect($parsed['rows'])
            ->groupBy(fn($r) => $r['client_code'] . '|' . $r['product_code'])
            ->map(fn($g) => [
                'client_name' => $g[0]['client_name'],
                'product_description' => $g[0]['product_description'],
                'quantity' => $g->sum('quantity'),
                'total_sales' => $g->sum('total_sales'),
                'is_manual' => false,
                'is_discount' => Sale::isDiscountRow($g[0]['product_description'], $g->sum('quantity'), $g->sum('total_sales')),
            ]);

        $dbGroups = $existing
            ->groupBy(fn($s) => $s->client_code . '|' . $s->product_code)
            ->map(fn($g) => [
                'client_name' => $g->first()->client_name,
                'product_description' => $g->first()->product_description,
                'quantity' => $g->sum('quantity'),
                'total_sales' => (float) $g->sum('total_sales'),
                'is_manual' => $g->contains(fn($s) => $s->is_manual),
                'is_discount' => $g->first()->is_discount,
            ]);

        $newInExcel = [];
        $changed = [];
        $sameCount = 0;

        foreach ($excelGroups as $key => $excel) {
            [$clientCode, $productCode] = explode('|', $key);
            if (!$dbGroups->has($key)) {
                $newInExcel[] = [
                    'client_code' => $clientCode,
                    'product_code' => $productCode,
                ] + $excel;
                continue;
            }

            $db = $dbGroups[$key];
            if ((int) $db['quantity'] !== (int) $excel['quantity']
                || abs($db['total_sales'] - $excel['total_sales']) > 0.01) {
                $changed[] = [
                    'client_code' => $clientCode,
                    'product_code' => $productCode,
                    'client_name' => $excel['client_name'] ?: $db['client_name'],
                    'product_description' => $excel['product_description'] ?: $db['product_description'],
                    'old_qty' => $db['quantity'],
                    'new_qty' => $excel['quantity'],
                    'old_sales' => $db['total_sales'],
                    'new_sales' => $excel['total_sales'],
                    'is_manual' => $db['is_manual'],
                    'is_discount' => $excel['is_discount'] || $db['is_discount'],
                ];
            } else {
                $sameCount++;
            }
        }

        $onlyInSystem = $dbGroups->keys()->diff($excelGroups->keys())
            ->map(function ($key) use ($dbGroups) {
                [$clientCode, $productCode] = explode('|', $key);
                return [
                    'client_code' => $clientCode,
                    'product_code' => $productCode,
                ] + $dbGroups[$key];
            })->values();

        $excelRows = collect($parsed['rows']);

        return view('compare', [
            'comparison' => [
                'month_label' => $monthLabel,
                'report_date' => $reportDate,
                'has_data' => $existing->isNotEmpty(),
                'same_count' => $sameCount,
                'excel_count' => $excelRows->count(),
                'db_count' => $existing->count(),
                'excel_units' => $excelRows->reject(fn($r) => Sale::isDiscountRow($r['product_description'], $r['quantity'], $r['total_sales']))->sum('quantity'),
                'excel_sales' => $excelRows->sum('total_sales'),
                'db_units' => $existing->reject(fn($s) => $s->is_discount)->sum('quantity'),
                'db_sales' => (float) $existing->sum('total_sales'),
                'new' => collect($newInExcel)->sortBy('client_name')->values(),
                'changed' => collect($changed)->sortBy('client_name')->values(),
                'missing' => $onlyInSystem->sortBy('client_name')->values(),
            ],
        ]);
    }

    /**
     * Clean and parse monetary amounts formatted in Spanish/European style.
     */
    private function cleanAmount($val)
    {
        // Si ya es numérico (PhpSpreadsheet ya lo convirtió), retornarlo directamente
        if (is_numeric($val)) {
            return (float) $val;
        }
        if (empty($val) || $val === '' || $val === null) {
            return 0.0;
        }
        $val = trim((string)$val);
        
        $isNegative = false;
        // Formato contable: monto entre paréntesis es negativo
        if (preg_match('/^\((.*)\)$/', $val, $pm)) {
            $isNegative = true;
            $val = trim($pm[1]);
        }
        if (str_starts_with($val, '--') || str_starts_with($val, '-')) {
            $isNegative = true;
            $val = ltrim($val, '-');
        }
        
        // Remover símbolos porcentuales, moneda y espacios
        // ('Bs.' antes que 'Bs' para no dejar un punto suelto)
        $val = str_replace(['Bs.', 'Bs', '%', ' '], '', $val);
        
        // Si está vacío después de limpiar
        if (empty($val)) {
            return 0.0;
        }
        
        // Si tiene coma, es formato en español (ej: 181.748,69 o --1.526.465,08)
        if (str_contains($val, ',')) {
            // Verificar si la coma es decimal o separador de miles
            $parts = explode(',', $val);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                // La coma es decimal (ej: 181,75)
                $val = str_replace('.', '', $val); // Quitar puntos de miles si existen
                $val = str_replace(',', '.', $val); // Reemplazar coma decimal por punto
            } else {
                // La coma es separador de miles (ej: 1,234,567.89)
                $val = str_replace(',', '', $val); // Quitar comas de miles
            }
        } else {
            // Si tiene más de un punto, son separadores de miles
            if (substr_count($val, '.') > 1) {
                $val = str_replace('.', '', $val);
            }
        }
        
        $num = (float) $val;
        return $isNegative ? -$num : $num;
    }

    /**
     * Return the Spanish name of a month.
     */
    private function getSpanishMonthName($monthNum)
    {
        $months = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre'
        ];

        return $months[$monthNum] ?? 'Mes';
    }

    /**
     * Show the manual entry form.
     */
    public function showManualEntry()
    {
        // Get all unique clients
        $clients = Sale::select('client_code', 'client_name')
            ->distinct()
            ->orderBy('client_name')
            ->get();

        // Get all unique products
        $products = Sale::select('product_code', 'product_description')
            ->distinct()
            ->orderBy('product_description')
            ->get();

        return view('manual-entry', compact('clients', 'products'));
    }

    /**
     * Store manually entered sale data (multiple entries).
     */
    public function storeManualEntry(Request $request)
    {
        $request->validate([
            'month'          => 'required|integer|min:1|max:12',
            'year'           => 'required|integer|min:2020|max:2099',
            'exchange_rate'  => 'required|numeric|gt:0',
            'entries'        => 'required|array|min:1',
            'entries.*.client_code'  => 'required|string',
            'entries.*.product_code' => 'required|string',
            'entries.*.quantity'     => 'required|numeric',
            'entries.*.total_sales_bs' => 'required|numeric',
        ]);

        $reportDate   = Carbon::create($request->year, $request->month, 1);
        $exchangeRate = (float) $request->exchange_rate;
        $savedCount   = 0;
        $errors       = [];

        foreach ($request->entries as $index => $entry) {
            $clientCode   = $entry['client_code'];
            $productCode  = $entry['product_code'];
            $quantity     = (float) $entry['quantity'];
            $totalSalesBs = (float) $entry['total_sales_bs'];

            // Get reference info: client and product can exist separately; allow new combinations
            $clientRef  = Sale::where('client_code', $clientCode)->first();
            $productRef = Sale::where('product_code', $productCode)->first();

            if (!$clientRef || !$productRef) {
                $errors[] = "Fila " . ($index + 1) . ": No se encontró información para el cliente/producto seleccionado.";
                continue;
            }

            // Check if a record already exists for this month+client+product
            $existing = Sale::where('report_date', $reportDate)
                ->where('client_code', $clientCode)
                ->where('product_code', $productCode)
                ->first();

            // Totals are stored in Bs (same as Excel import); dashboard divides by exchange_rate
            $totalCostBs    = $totalSalesBs * 0.15;
            $totalUtilityBs = $totalSalesBs - $totalCostBs;

            if ($existing) {
                $newQuantity       = $existing->quantity + $quantity;
                $newTotalSalesBs   = $existing->total_sales + $totalSalesBs;
                $newTotalCostBs    = $newTotalSalesBs * 0.15;
                $newTotalUtilityBs = $newTotalSalesBs - $newTotalCostBs;

                $existing->quantity           = $newQuantity;
                $existing->total_sales        = $newTotalSalesBs;
                $existing->total_cost         = $newTotalCostBs;
                $existing->total_utility      = $newTotalUtilityBs;
                $existing->utility_percentage = $newTotalSalesBs > 0
                    ? ($newTotalUtilityBs / $newTotalSalesBs) * 100
                    : 0;
                $existing->is_manual          = true;
                $existing->exchange_rate      = $exchangeRate;
                $existing->save();
            } else {
                Sale::create([
                    'report_date'        => $reportDate,
                    'exchange_rate'      => $exchangeRate,
                    'client_code'        => $clientCode,
                    'client_name'        => $clientRef->client_name,
                    'client_class'       => $clientRef->client_class,
                    'product_code'       => $productCode,
                    'product_description'=> $productRef->product_description,
                    'quantity'           => $quantity,
                    'total_sales'        => $totalSalesBs,
                    'total_cost'         => $totalCostBs,
                    'total_utility'      => $totalUtilityBs,
                    'utility_percentage' => $totalSalesBs > 0 ? ($totalUtilityBs / $totalSalesBs) * 100 : 0,
                    'is_manual'          => true,
                ]);
            }

            $savedCount++;
        }

        if (!empty($errors)) {
            return back()->withErrors($errors);
        }

        $monthLabel = $this->getSpanishMonthName($request->month) . ' ' . $request->year;

        return redirect()->route('dashboard')->with('success', "{$savedCount} venta(s) agregada(s) correctamente a {$monthLabel}.");
    }

    /**
     * Show the manual entry form pre-filled with a full month of sales.
     */
    public function editMonth($date)
    {
        try {
            $carbonDate = Carbon::parse($date);
        } catch (\Exception $e) {
            return redirect()->route('dashboard')->withErrors(['date' => 'La fecha del mes no es válida.']);
        }

        $sales = Sale::whereYear('report_date', $carbonDate->year)
            ->whereMonth('report_date', $carbonDate->month)
            ->get();

        if ($sales->isEmpty()) {
            return redirect()->route('dashboard')->withErrors(['month' => 'No hay ventas registradas para el mes seleccionado.']);
        }

        $exchangeRate = $sales->first()->exchange_rate;

        $existingEntries = $sales->groupBy('client_code')->map(function ($items) {
            return [
                'client_code' => $items->first()->client_code,
                'client_name' => $items->first()->client_name,
                'products' => $items->map(function ($s) {
                    return [
                        'product_code' => $s->product_code,
                        'product_description' => $s->product_description,
                        'quantity' => $s->quantity,
                        'total_sales_bs' => $s->total_sales,
                        'is_manual' => $s->is_manual,
                    ];
                })->values(),
            ];
        })->values();

        $clients = Sale::select('client_code', 'client_name')->distinct()->orderBy('client_name')->get();
        $products = Sale::select('product_code', 'product_description')->distinct()->orderBy('product_description')->get();

        $editMonthLabel = $this->getSpanishMonthName($carbonDate->month) . ' ' . $carbonDate->year;

        return view('manual-entry', [
            'editDate' => $carbonDate->format('Y-m-d'),
            'editMonth' => $carbonDate->month,
            'editYear' => $carbonDate->year,
            'editMonthLabel' => $editMonthLabel,
            'editExchangeRate' => $exchangeRate,
            'existingEntries' => $existingEntries,
            'clients' => $clients,
            'products' => $products,
        ]);
    }

    /**
     * Replace all sales for a given month using the manual entry form data.
     */
    public function updateMonth(Request $request, $date)
    {
        $request->validate([
            'exchange_rate' => 'required|numeric|gt:0',
            'entries' => 'required|array|min:1',
            'entries.*.client_code' => 'required|string',
            'entries.*.product_code' => 'required|string',
            'entries.*.quantity' => 'required|numeric',
            'entries.*.total_sales_bs' => 'required|numeric',
        ]);

        try {
            $reportDate = Carbon::parse($date);
        } catch (\Exception $e) {
            return back()->withErrors(['date' => 'La fecha del mes no es válida.'])->withInput();
        }

        $exchangeRate = (float) $request->exchange_rate;

        // Load client/product reference names before clearing the month
        $clientCodes = collect($request->entries)->pluck('client_code')->unique()->filter()->values();
        $productCodes = collect($request->entries)->pluck('product_code')->unique()->filter()->values();

        $clientMap = Sale::whereIn('client_code', $clientCodes)->get()->keyBy('client_code');
        $productMap = Sale::whereIn('product_code', $productCodes)->get()->keyBy('product_code');

        $records = [];
        foreach ($request->entries as $index => $entry) {
            $clientCode = $entry['client_code'];
            $productCode = $entry['product_code'];
            $quantity = (float) $entry['quantity'];
            $totalSalesBs = (float) $entry['total_sales_bs'];

            $clientRef = $clientMap->get($clientCode);
            $productRef = $productMap->get($productCode);

            if (!$clientRef || !$productRef) {
                return back()->withErrors(['entries' => 'Fila ' . ($index + 1) . ': No se encontró información para el cliente/producto seleccionado.'])->withInput();
            }

            $totalCostBs = $totalSalesBs * 0.15;
            $totalUtilityBs = $totalSalesBs - $totalCostBs;

            $records[] = [
                'report_date' => $reportDate->format('Y-m-d'),
                'exchange_rate' => $exchangeRate,
                'client_code' => $clientCode,
                'client_name' => $clientRef->client_name,
                'client_class' => $clientRef->client_class,
                'product_code' => $productCode,
                'product_description' => $productRef->product_description,
                'quantity' => $quantity,
                'total_sales' => $totalSalesBs,
                'total_cost' => $totalCostBs,
                'total_utility' => $totalUtilityBs,
                'utility_percentage' => $totalSalesBs > 0 ? ($totalUtilityBs / $totalSalesBs) * 100 : 0,
                'is_manual' => !empty($entry['is_manual']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($reportDate, $records) {
            Sale::whereYear('report_date', $reportDate->year)
                ->whereMonth('report_date', $reportDate->month)
                ->delete();
            Sale::insert($records);
        });

        $monthLabel = $this->getSpanishMonthName($reportDate->month) . ' ' . $reportDate->year;

        return redirect()->route('dashboard', ['month' => $reportDate->format('Y-m-d')])->with('success', "Se reemplazaron " . count($records) . " registros de {$monthLabel}.");
    }

    /**
     * Update only the exchange rate for all sales of a given month.
     * Does not modify quantities or any other field.
     */
    public function updateRate(Request $request)
    {
        $request->validate([
            'month'         => 'required|date',
            'exchange_rate' => 'required|numeric|gt:0',
        ]);

        $reportDate = Carbon::parse($request->month);

        $updated = Sale::whereYear('report_date', $reportDate->year)
            ->whereMonth('report_date', $reportDate->month)
            ->update(['exchange_rate' => (float) $request->exchange_rate]);

        $monthLabel = $this->getSpanishMonthName($reportDate->month) . ' ' . $reportDate->year;

        return redirect()->route('dashboard', ['month' => $reportDate->format('Y-m-d')])
            ->with('success', "Tasa de cambio actualizada en {$updated} registro(s) de {$monthLabel}.");
    }

    /**
     * List sales with filtering and pagination.
     */
    public function list(Request $request)
    {
        $query = Sale::query();

        // 1. Filtrado por mes
        $selectedMonthVal = $request->input('month');
        if ($selectedMonthVal) {
            $query->whereDate('report_date', $selectedMonthVal);
        }

        // 2. Filtrado por cliente
        $selectedClient = $request->input('client');
        if ($selectedClient) {
            $query->where('client_code', $selectedClient);
        }

        // 3. Búsqueda por producto o texto general
        $search = $request->input('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('product_code', 'like', '%' . $search . '%')
                  ->orWhere('product_description', 'like', '%' . $search . '%')
                  ->orWhere('client_name', 'like', '%' . $search . '%')
                  ->orWhere('client_code', 'like', '%' . $search . '%');
            });
        }

        // Obtener los registros paginados (50 por página)
        $sales = $query->orderBy('report_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(50)
            ->withQueryString();

        // Obtener meses disponibles para el filtro
        $availableDates = Sale::select('report_date')
            ->distinct()
            ->orderBy('report_date', 'desc')
            ->pluck('report_date');

        $months = $availableDates->map(function ($date) {
            $carbon = Carbon::parse($date);
            return [
                'val' => $carbon->format('Y-m-d'),
                'label' => $this->getSpanishMonthName($carbon->month) . ' ' . $carbon->year,
            ];
        });

        // Obtener lista completa de clientes únicos
        $clients = Sale::select('client_code', 'client_name')
            ->distinct()
            ->orderBy('client_name')
            ->get();

        // Obtener lista completa de productos únicos
        $products = Sale::select('product_code', 'product_description')
            ->distinct()
            ->orderBy('product_description')
            ->get();

        return view('sales', compact('sales', 'months', 'clients', 'products', 'selectedMonthVal', 'selectedClient', 'search'));
    }

    /**
     * List only discount/adjustment rows (negative values or discount
     * descriptions) with the same filters as the sales list.
     */
    public function discountsIndex(Request $request)
    {
        $query = Sale::query()->whereRaw(Sale::discountConditionsSql());

        // 1. Filtrado por mes
        $selectedMonthVal = $request->input('month');
        if ($selectedMonthVal) {
            $query->whereDate('report_date', $selectedMonthVal);
        }

        // 2. Filtrado por cliente
        $selectedClient = $request->input('client');
        if ($selectedClient) {
            $query->where('client_code', $selectedClient);
        }

        // 3. Búsqueda por producto o texto general
        $search = $request->input('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('product_code', 'like', '%' . $search . '%')
                  ->orWhere('product_description', 'like', '%' . $search . '%')
                  ->orWhere('client_name', 'like', '%' . $search . '%')
                  ->orWhere('client_code', 'like', '%' . $search . '%');
            });
        }

        $sales = $query->orderBy('report_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(50)
            ->withQueryString();

        $availableDates = Sale::select('report_date')
            ->distinct()
            ->orderBy('report_date', 'desc')
            ->pluck('report_date');

        $months = $availableDates->map(function ($date) {
            $carbon = Carbon::parse($date);
            return [
                'val' => $carbon->format('Y-m-d'),
                'label' => $this->getSpanishMonthName($carbon->month) . ' ' . $carbon->year,
            ];
        });

        $clients = Sale::select('client_code', 'client_name')
            ->distinct()
            ->orderBy('client_name')
            ->get();

        $products = Sale::select('product_code', 'product_description')
            ->distinct()
            ->orderBy('product_description')
            ->get();

        return view('discounts', compact('sales', 'months', 'clients', 'products', 'selectedMonthVal', 'selectedClient', 'search'));
    }

    private function normalizeProductDescription(?string $description): string
    {
        $d = str_replace(
            ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü', 'Ñ'],
            ['A', 'E', 'I', 'O', 'U', 'U', 'N'],
            mb_strtoupper((string) $description)
        );
        return (string) preg_replace('/[^A-Z0-9]/u', '', $d);
    }

    /**
     * Cluster product variants: pairs sharing a normalized description
     * merge into one product (codes are ignored on purpose so the same
     * product sold under different barcodes unifies). Expects row objects
     * with: product_code, product_description, client_code, qty, usd,
     * last_date. Returns objects: product_code, product_description,
     * total_qty, total_sales, total_sales_usd, clients_count, last_date,
     * variants.
     */
    private function clusterProducts($rows): \Illuminate\Support\Collection
    {
        $pairs = [];
        $byDesc = [];

        foreach ($rows as $r) {
            $key = (string) $r->product_code . '|' . (string) $r->product_description;
            if (! isset($pairs[$key])) {
                $pairs[$key] = [
                    'code' => $r->product_code,
                    'desc' => $r->product_description,
                    'qty' => 0.0,
                    'usd' => 0.0,
                    'clients' => [],
                    'last' => null,
                ];
            }
            $pairs[$key]['qty'] += (float) $r->qty;
            $pairs[$key]['usd'] += (float) $r->usd;
            if ($r->client_code !== null && $r->client_code !== '') {
                $pairs[$key]['clients'][$r->client_code] = true;
            }
            if ($r->last_date && ($pairs[$key]['last'] === null || $pairs[$key]['last'] > $pairs[$key]['last'])) {
                $pairs[$key]['last'] = $r->last_date;
            }
            $nd = $this->normalizeProductDescription($r->product_description);
            if ($nd !== '') {
                $byDesc[$nd][] = $key;
            }
        }

        // Union-Find sobre los pares (code|desc)
        $parent = array_fill_keys(array_keys($pairs), null);
        $find = function ($k) use (&$parent, &$find) {
            if ($parent[$k] === null) {
                return $k;
            }
            return $parent[$k] = $find($parent[$k]);
        };
        $union = function ($a, $b) use (&$parent, &$find) {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                $parent[$rb] = $ra;
            }
        };
        foreach (array_values($byDesc) as $keys) {
            $keys = array_values(array_unique($keys));
            for ($i = 1; $i < count($keys); $i++) {
                $union($keys[0], $keys[$i]);
            }
        }

        $clusters = [];
        foreach ($pairs as $key => $_) {
            $clusters[$find($key)][] = $key;
        }

        return collect($clusters)->map(function ($keys) use ($pairs) {
            // Representante: la variante con mayores ventas
            $best = collect($keys)->sortByDesc(fn ($k) => $pairs[$k]['usd'])->first();
            $clients = [];
            $last = null;
            foreach ($keys as $k) {
                $clients += $pairs[$k]['clients'];
                if ($pairs[$k]['last'] && ($last === null || $pairs[$k]['last'] > $last)) {
                    $last = $pairs[$k]['last'];
                }
            }
            $usd = array_sum(array_map(fn ($k) => $pairs[$k]['usd'], $keys));

            return (object) [
                'product_code' => $pairs[$best]['code'],
                'product_description' => $pairs[$best]['desc'],
                'codes' => array_values(array_unique(array_map(fn ($k) => $pairs[$k]['code'], $keys))),
                'total_qty' => array_sum(array_map(fn ($k) => $pairs[$k]['qty'], $keys)),
                'total_sales' => $usd,
                'total_sales_usd' => $usd,
                'clients_count' => count($clients),
                'last_date' => $last,
                'variants' => count($keys),
            ];
        })->values();
    }

    /**
     * Product catalog: unique products from sales. Description-keyword
     * discount rows are excluded; negative product rows (returns) stay
     * so their quantity/amount nets out like in the charts.
     */
    public function productsIndex(Request $request)
    {
        $discountConditions = Sale::discountDescriptionSql();

        $baseQuery = function () use ($request, $discountConditions) {
            $query = Sale::query()->whereRaw('NOT ' . $discountConditions);

            $selectedMonthVal = $request->input('month');
            if ($selectedMonthVal) {
                $query->whereDate('report_date', $selectedMonthVal);
            }

            $search = $request->input('search');
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('product_code', 'like', '%' . $search . '%')
                      ->orWhere('product_description', 'like', '%' . $search . '%');
                });
            }

            return $query;
        };

        // Columna de ordenamiento (por defecto: ventas USD desc)
        $sortMap = [
            'name' => 'product_description',
            'code' => 'product_code',
            'qty' => 'total_qty',
            'sales' => 'total_sales_usd',
            'clients' => 'clients_count',
            'last_date' => 'last_date',
        ];
        $sort = $request->input('sort', 'sales');
        $sort = array_key_exists($sort, $sortMap) ? $sort : 'sales';
        $direction = strtolower($request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        // Filas por par (código|descripción) + cliente, luego se unen las
        // variantes del mismo producto con clusterProducts()
        $rows = $baseQuery()
            ->select('product_code', 'product_description', 'client_code')
            ->selectRaw('SUM(quantity) as qty')
            ->selectRaw('SUM(total_sales / COALESCE(NULLIF(exchange_rate, 0), 1)) as usd')
            ->selectRaw('MAX(report_date) as last_date')
            ->groupBy('product_code', 'product_description', 'client_code')
            ->get();

        $clustered = $this->clusterProducts($rows);

        $clustered = $direction === 'asc'
            ? $clustered->sortBy($sortMap[$sort], SORT_NATURAL | SORT_FLAG_CASE)->values()
            : $clustered->sortByDesc($sortMap[$sort], SORT_NATURAL | SORT_FLAG_CASE)->values();

        $totals = (object) [
            'products_count' => $clustered->count(),
            'total_qty' => $clustered->sum('total_qty'),
            'total_sales_usd' => $clustered->sum('total_sales_usd'),
        ];

        // Paginación manual sobre la colección ya agrupada
        $perPage = 50;
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $products = new \Illuminate\Pagination\LengthAwarePaginator(
            $clustered->forPage($page, $perPage)->values(),
            $clustered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $availableDates = Sale::select('report_date')
            ->distinct()
            ->orderBy('report_date', 'desc')
            ->pluck('report_date');

        $months = $availableDates->map(function ($date) {
            $carbon = Carbon::parse($date);
            return [
                'val' => $carbon->format('Y-m-d'),
                'label' => $this->getSpanishMonthName($carbon->month) . ' ' . $carbon->year,
            ];
        });

        return view('products', [
            'products' => $products,
            'totals' => $totals,
            'months' => $months,
            'selectedMonthVal' => $request->input('month'),
            'search' => $request->input('search'),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    /**
     * List unique clients (grouped from sales) for the client management module.
     */
    public function clientsIndex(Request $request)
    {
        $search = $request->input('search');

        $query = Sale::query();
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('client_code', 'like', '%' . $search . '%')
                  ->orWhere('client_name', 'like', '%' . $search . '%')
                  ->orWhere('client_class', 'like', '%' . $search . '%');
            });
        }

        $clients = $query->select(
                'client_code',
                'client_name',
                'client_class',
                DB::raw('COUNT(*) as records'),
                DB::raw('SUM(' . Sale::unitsExcludingDiscountsSql() . ') as total_qty'),
                DB::raw('SUM(' . Sale::signedAmountSql('total_sales') . ' / COALESCE(NULLIF(exchange_rate, 0), 1)) as total_sales')
            )
            ->groupBy('client_code', 'client_name', 'client_class')
            ->orderBy('client_name')
            ->paginate(50)
            ->withQueryString();

        // Clases existentes para autocompletar en el formulario de edición
        $classesList = Sale::whereNotNull('client_class')
            ->where('client_class', '!=', '')
            ->select('client_class')->distinct()->orderBy('client_class')
            ->pluck('client_class');

        return view('clients', compact('clients', 'search', 'classesList'));
    }

    /**
     * Update client info (code, name, class) across ALL their sale records.
     */
    public function updateClient(Request $request)
    {
        $request->validate([
            'original_code' => 'required|string',
            'client_code'   => 'required|string|max:255',
            'client_name'   => 'required|string|max:255',
            'client_class'  => 'nullable|string|max:255',
        ]);

        $updated = Sale::where('client_code', $request->original_code)->update([
            'client_code'  => $request->client_code,
            'client_name'  => $request->client_name,
            'client_class' => $request->client_class ?: null,
        ]);

        return back()->with('success', "Cliente actualizado en {$updated} registro(s) de venta.");
    }

    /**
     * Get sale details in JSON format.
     */
    public function editJson($id)
    {
        $sale = Sale::findOrFail($id);
        
        $carbonDate = Carbon::parse($sale->report_date);
        $sale->month = $carbonDate->format('n');
        $sale->year = $carbonDate->format('Y');

        return response()->json($sale);
    }

    /**
     * Update an existing sale.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'month'          => 'required|integer|min:1|max:12',
            'year'           => 'required|integer|min:2020|max:2099',
            'exchange_rate'  => 'required|numeric|gt:0',
            'client_code'    => 'required|string',
            'product_code'   => 'required|string',
            'quantity'       => 'required|numeric',
            'total_sales'    => 'required|numeric',
            'total_cost'     => 'required|numeric',
            'total_utility'  => 'required|numeric',
        ]);

        $sale = Sale::findOrFail($id);

        $clientRef  = Sale::where('client_code', $request->client_code)->first();
        $productRef = Sale::where('product_code', $request->product_code)->first();

        $reportDate = Carbon::create($request->year, $request->month, 1);

        $sale->report_date        = $reportDate;
        $sale->exchange_rate      = (float) $request->exchange_rate;
        $sale->client_code        = $request->client_code;
        $sale->client_name        = $clientRef ? $clientRef->client_name : $sale->client_name;
        $sale->client_class       = $clientRef ? $clientRef->client_class : $sale->client_class;
        $sale->product_code       = $request->product_code;
        $sale->product_description = $productRef ? $productRef->product_description : $sale->product_description;
        $sale->quantity           = (float) $request->quantity;
        $sale->total_sales        = (float) $request->total_sales;
        $sale->total_cost         = (float) $request->total_cost;
        $sale->total_utility      = (float) $request->total_utility;
        $sale->utility_percentage = $request->total_sales > 0 ? ($sale->total_utility / $sale->total_sales) * 100 : 0;
        
        $sale->save();

        return back()->with('success', 'El registro de venta ha sido actualizado correctamente.');
    }

    /**
     * Delete a sale.
     */
    public function destroy($id)
    {
        $sale = Sale::findOrFail($id);
        $sale->delete();

        return back()->with('success', 'El registro de venta ha sido eliminado correctamente.');
    }

    /**
     * Bulk delete: removes all sale rows whose ids were selected.
     */
    public function bulkDestroy(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []), 'is_numeric');
        if (empty($ids)) {
            return back()->withErrors(['ids' => 'No seleccionaste ningún registro para eliminar.']);
        }

        $deleted = Sale::whereIn('id', $ids)->delete();

        return back()->with('success', "Se eliminaron {$deleted} registro(s) correctamente.");
    }
}
