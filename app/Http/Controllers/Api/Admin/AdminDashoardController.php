<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Client;
use App\Models\Famille;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\Supplyer;
use App\Traits\ApiAppUtilityTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminDashoardController extends Controller
{
    use ApiAppUtilityTrait;
    public function dashboard()
    {
        if (!Auth::check()) {
            return response()->json([
                'status' => 401,
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $totalSales = Sale::where('is_deleted', 0)->count();
        $totalRevenue = Sale::where('is_deleted', 0)->sum('paid');
        $totalClients = Client::where('is_deleted', 0)->count();
        $totalProducts = Produit::where('is_deleted', 0)->count();
        $totalStocks = Produit::where('is_deleted', 0)->sum('stock');
        $outOfStockProducts = Produit::where('is_deleted', 0)->where('stock', '<=', 0)->count();
        $lowStockProducts = Produit::where('is_deleted', 0)->whereColumn('stock', '<=', 'seuil')->count();
        $pendingOrdersCount = Sale::where('is_deleted', 0)->where("status", 'pending')->count();
        $stocksValue = Produit::where('is_deleted', 0)->sum(DB::raw('stock * purchase_price'));
        $totalSupplyers = Supplyer::count();
        $totalCategories = Category::count();
        $totalFamilles = Famille::count();
        $pendingSales = Sale::where('is_deleted', 0)
            ->whereColumn('paid', '<', 'total_amount')
            ->orderByDesc('id')
            ->limit(20)
            ->get();
        $data = [
            'total_sales' => $totalSales,
            'total_revenue' => $totalRevenue,
            'total_clients' => $totalClients,
            'total_products' => $totalProducts,
            'total_stocks' => $totalStocks,
            'total_stocks_value' => $stocksValue,
            'total_supplyers' => $totalSupplyers,
            'total_categories' => $totalCategories,
            'total_familles' => $totalFamilles,
            'pending_sales' => $pendingSales,
            'pending_orders_count' => $pendingOrdersCount,
            'out_of_stock_products' => $outOfStockProducts,
            'low_stock_products' => $lowStockProducts
        ];


        return response()->json([
            'status' => 200,
            'data' => $data,
            'message' => 'Dashboard data retrieved successfully',
        ], 200);
    }

    public function getSalesAndBuysDataPeriodly(Request $request)
    {
        // default start date is the yesterday of the last month and default end date is the today's day of the current month
        $dateR = $this->getDateRange($request, true);
        if ($dateR === null) {
            return response()->json([
                'status' => 400,
                'message' => 'Invalid date format',
            ], 400);
        }
        $startDate = $dateR['start_date'];
        $endDate = $dateR['end_date'];

        try {
            // all sales in Sale model between start date and end date grouped by day
            $salesData = Sale::whereDate('date', '>=', $startDate)
                ->whereDate('date', '<=', $endDate)
                ->select(DB::raw('DATE(date) as date'), DB::raw('SUM(paid) as total_sales'))
                ->groupBy(DB::raw('DATE(date)'))
                ->get();

            // all buys in Mouvement model type 'in' between start date and end date grouped by day
            $buyData = DB::table('mouvements')
                ->where('type', 'in')
                ->whereDate('mouvements.date', '>=', $startDate)
                ->whereDate('mouvements.date', '<=', $endDate)->select(DB::raw('DATE(mouvements.date) as date'), DB::raw('SUM(mouvements.quantity *mouvements.unit_price) as total_buys'))
                ->groupBy(DB::raw('DATE(mouvements.date)'))
                ->get();
            return response()->json([
                'status' => 200,
                'data' => [
                    'sales' => $salesData,
                    'buys' => $buyData,
                    'range' => [
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                    ],
                ],
                'message' => 'Sales and buys data retrieved successfully',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function getTop10BestSellingDataPeriodly(Request $request)
    {
        $dateR = $this->getDateRange($request, true);
        if ($dateR === null) {
            return response()->json([
                'status' => 400,
                'message' => 'Invalid date format',
            ], 400);
        }
        $startDate = $dateR['start_date'];
        $endDate = $dateR['end_date'];
        // je veux aussi obtenir cette charte, les 10 premiers produits les mieux vendus 
        try {
            $bestSelling =  DB::table('sales')
                ->join('sale_details', 'sales.id', '=', 'sale_details.sale_id')
                ->join('produits', 'sale_details.produit_id', '=', 'produits.id')
                ->whereDate('sales.date', '>=', $startDate)
                ->whereDate('sales.date', '<=', $endDate)
                ->select([
                    'produits.id',
                    'produits.name',
                    DB::raw('SUM(sale_details.quantity) as total_quantity'),
                    DB::raw('SUM(sale_details.quantity * sale_details.unit_price) as total_amount')
                ])
                ->groupBy('produits.id', 'produits.name')
                ->orderByDesc('total_amount')
                ->limit(10)
                ->get();

            return response()->json([
                'status' => 200,
                'data' => $bestSelling,
                'message' => 'Top 10 best selling products retrieved successfully',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function getTotalAmountSalePeriodly(Request $request)
    {
        $keyword = $request->input('keyword');
        if (!$keyword || empty($keyword)) {
            $total_sales = Sale::whereDate('sales.date', '>=', now()->today())
                ->whereDate('sales.date', '<=', now()->today())->get();
            if ($total_sales) {
                $total_amount = $total_sales->sum('paid');
            } else {
                $total_amount = 0;
            }
            return response()->json([
                'status' => 200,
                'total_amount' => $total_amount,
                'message' => 'total_amount',
            ], 200);
        }
        $dateR = $this->getDateRange($request, true);
        if ($dateR === null) {
            return response()->json([
                'status' => 400,
                'message' => 'Invalid date format',
            ], 400);
        }
        $startDate = $dateR['start_date'];
        $endDate = $dateR['end_date'];
        // je veux aussi obtenir cette charte, les 10 premiers produits les mieux vendus 
        try {
            $total_sales = Sale::whereDate('sales.date', '>=', $startDate)
                ->whereDate('sales.date', '<=', $endDate)->get();
            if ($total_sales) {
                $total_amount = $total_sales->sum('paid');
            } else {
                $total_amount = 0;
            }


            return response()->json([
                'status' => 200,
                'total_amount' => $total_amount,
                'message' => 'total_amount',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'An error occurred while retrieving data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
