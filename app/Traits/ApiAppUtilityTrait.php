<?php

namespace App\Traits;

use App\Models\Category;
use App\Models\Client;
use App\Models\Famille;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Supplyer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;


trait ApiAppUtilityTrait
{


    function uploadFile(Request $request, string $inputName, string $inputData, string $path, $oldPath = null): string
    {
        if (!empty($request->{$inputData})) {
            if ($inputName != "") {
                $fileName = "media_" . Str::random(8) . '_' . $request->{$inputName};
            } else {
                $fileName = Str::random(8);
            }
            $filePath = public_path($path . '/' . $fileName);

            if ($oldPath != null && $oldPath != "assets/avatar-1.png" && $oldPath != "default/share_link.png") {
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
            file_put_contents($filePath, base64_decode($request->{$inputData}));


            return $path . '/' . $fileName;
        }

        return '';
    }


    function normalizePhoneNumber(string $input): ?string
    {
        // Supprimer espaces, tirets, parenthèses
        $number = preg_replace('/[\s\-\(\)]/', '', $input);

        // Supprimer indicatifs +228, 00228, ou 228 s’ils existent
        $number = preg_replace('/^(?:\+228|00228|228)/', '', $number);

        // Vérifier si le reste fait bien 8 chiffres
        if (preg_match('/^\d{8}$/', $number)) {
            return '+228' . $number;
        }

        return null;
    }

    // gen unique ref [invoice, sale, mouvement]
    private function generateRefs($model, $prefix)
    {
        $date = date('Ymd');
        $count = $model::whereDate('created_at', $date)->count() + 1;
        return $prefix . '-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
    public function generateUniqueRefs($model, $column, $prefix)
    {
        $maxAttempts = 100;

        for ($i = 0; $i < $maxAttempts; $i++) {
            $gen = $this->generateRefs($model, $prefix);

            // Vérifier l'unicité
            if (!$model::where($column, $gen)->first()) {
                return $gen;
            }

            // Wait a bit to ensure different timestamp
            usleep(10000);
        }

        // Fallback: numéro fortement aléatoire
        return $prefix . '-' . time() . '-' . rand(1000, 9999);
    }

    public function updateProductStock($prodId, $mouvType, $quantity)
    {
        $produit = Produit::find($prodId);
        if (!$produit) {
            throw new \InvalidArgumentException('Produit non trouve');
        }

        $quantity = (int) $quantity;
        $newStock =  $mouvType === "out" ? $produit->stock - $quantity : $produit->stock + $quantity;
        if ($newStock < 0) {
            throw new \InvalidArgumentException('Stock insuffisant');
        }

        if ($mouvType === "in") {
            $produit->increment('stock', $quantity, ['synced' => 0]);
        } elseif ($mouvType === "out") {
            $produit->decrement('stock', $quantity, ['synced' => 0]);
        } elseif ($mouvType === "ajust") {
            $produit->update([
                'stock' => $newStock,
                'synced' => 0,
            ]);
        }
        return $newStock;
    }

    // 

    public function checkInternetConnectivity()
    {
        $connected = @fsockopen("www.google.com", 80);
        if ($connected) {
            fclose($connected);
            return true;
        }
        return false;
    }
    public function checkLocalConnection()
    {
        $uri = request()->getRequestUri();
        // if uri contains :8000
        if (strpos($uri, ':8000') !== false) {
            return true;
        }
        return false;
    }
    public function canRunSynchronization()
    {
        return Auth::check();
    }

    public function synchSalesAndInvoices()
    {
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(Sale::class);
            \App\Jobs\DataSynchronJob::dispatch(SaleDetail::class);
            \App\Jobs\DataSynchronJob::dispatch(Invoice::class);
            \App\Jobs\DataSynchronJob::dispatch(InvoiceDetail::class);
            \App\Jobs\DataSynchronJob::dispatch(Mouvement::class);
            \App\Jobs\DataSynchronJob::dispatch(Produit::class);
        }
    }

    public function getDateRange(Request $request, bool $isAutoFilter = false)
    {
        $startDate = null;
        $endDate = null;
        $defaultDateR = $this->getDefaultDateRange();
        if ($isAutoFilter) {
            $startDate = $defaultDateR['start_date'];
            $endDate = $defaultDateR['end_date'];
        }
        $keyword = $request->input('keyword');
        if ($keyword && !empty($keyword)) {
            $dateRange = $this->parseKeyWordToDate($keyword);
            if (!$dateRange) {
                return null;
            }
            $startDate = $dateRange[0];
            $endDate = $dateRange[1];
        }
        $startDateInput = $request->input('start_date') ?? null;
        $endDateInput = $request->input('end_date') ?? null;
        if ($startDateInput) {
            $startDate = $startDateInput;
        }
        if ($endDateInput) {
            $endDate = $endDateInput;
        }
        if (!$startDate || !$endDate) {
            return null;
        }
        // check dates format
        try {
            $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
            $endDate = \Carbon\Carbon::parse($endDate)->endOfDay();
            return [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }
    public function getDefaultDateRange()
    {
        return [
            'start_date' => now()->copy()->subMonth()->subDay()->startOfDay(),
            'end_date' => now()->copy()->endOfDay(),
        ];
    }
    public function parseKeyWordToDate($keyword)
    {
        $today = now();
        switch ($keyword) {
            case 'today':
                return [$today->copy()->startOfDay(), $today->copy()->endOfDay()];
            case 'yesterday':
                return [$today->copy()->subDay()->startOfDay(), $today->copy()->subDay()->endOfDay()];
            case 'this_week':
                return [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()];
            case 'last_week':
                return [$today->copy()->subWeek()->startOfWeek(), $today->copy()->subWeek()->endOfWeek()];
            case 'this_month':
                return [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()];
            case 'last_month':
                return [$today->copy()->subMonth()->startOfMonth(), $today->copy()->subMonth()->endOfMonth()];
            case 'this_year':
                return [$today->copy()->startOfYear(), $today->copy()->endOfYear()];
            case 'last_year':
                return [$today->copy()->subYear()->startOfYear(), $today->copy()->subYear()->endOfYear()];
            default:
                return null;
        }
    }
}
