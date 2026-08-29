<?php

namespace App\Traits;

use App\Jobs\DataSynchronJob;
use App\Jobs\SyncTableGroupJob;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Mouvement;
use App\Models\Produit;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait ApiAppUtilityTrait
{
    public function uploadFile(Request $request, string $inputName, string $inputData, string $path, $oldPath = null): string
    {
        if (! empty($request->{$inputData})) {
            if ($inputName != '') {
                $fileName = 'media_' . Str::random(8) . '_' . $request->{$inputName};
            } else {
                $fileName = Str::random(8);
            }
            $filePath = public_path($path . '/' . $fileName);

            if ($oldPath != null && $oldPath != 'assets/avatar-1.png' && $oldPath != 'default/share_link.png') {
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
            file_put_contents($filePath, base64_decode($request->{$inputData}));

            return $path . '/' . $fileName;
        }

        return '';
    }

    public function normalizePhoneNumber(string $input): ?string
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
            if (! $model::where($column, $gen)->first()) {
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
        $produit = Produit::where('id', $prodId)->lockForUpdate()->first();
        if (! $produit) {
            throw new \InvalidArgumentException('Produit non trouve');
        }

        $signedQty = is_string($quantity) && preg_match('/^[+-]/', $quantity)
            ? (int) $quantity
            : (int) $quantity;
        $absQty = abs($signedQty);

        if ($mouvType === 'out') {
            $updated = Produit::where('id', $prodId)
                ->where('stock', '>=', $absQty)
                ->decrement('stock', $absQty, ['synced' => 0]);
            if (! $updated) {
                throw new \InvalidArgumentException('Stock insuffisant');
            }
            $produit->refresh();

            return $produit->stock;
        }

        if ($mouvType === 'in') {
            $produit->increment('stock', $absQty, ['synced' => 0]);
            $produit->refresh();

            return $produit->stock;
        }

        if ($mouvType === 'ajust') {
            $newStock = $produit->stock + $signedQty;
            if ($newStock < 0) {
                throw new \InvalidArgumentException('Stock insuffisant');
            }
            $produit->update([
                'stock' => $newStock,
                'synced' => 0,
            ]);

            return $newStock;
        }

        throw new \InvalidArgumentException('Type de mouvement invalide');
    }

    //

    public function checkInternetConnectivity()
    {
        $apiUrl = config('services.sync.api_url', env('API_URL'));
        if (! $apiUrl) {
            return false;
        }

        $host = parse_url($apiUrl, PHP_URL_HOST);
        $port = parse_url($apiUrl, PHP_URL_PORT)
            ?: (parse_url($apiUrl, PHP_URL_SCHEME) === 'https' ? 443 : 80);

        if (! $host) {
            return false;
        }

        $connected = @fsockopen($host, (int) $port, $errno, $errstr, 3);
        if ($connected) {
            fclose($connected);

            return true;
        }

        return false;
    }

    // Vrai si $user porte le rôle super-admin et qu'aucun autre utilisateur ne le porte —
    // sert à bloquer les actions qui laisseraient le système sans aucun super-admin.
    public function isLastSuperAdmin(User $user): bool
    {
        if (! $user->hasRole('super-admin')) {
            return false;
        }

        return User::role('super-admin')->count() === 1;
    }

    public function isLocalInstance(): bool
    {
        $localPort = config('services.sync.local_port', env('LOCAL_PORT'));

        return $localPort && str_contains((string) request()->url(), (string) $localPort);
    }

    public function dispatchTableSync(string ...$tableClasses): void
    {
        if (! $this->isLocalInstance() || $tableClasses === []) {
            return;
        }

        if (count($tableClasses) === 1) {
            DataSynchronJob::dispatch($tableClasses[0]);

            return;
        }

        SyncTableGroupJob::dispatch($tableClasses);
    }

    public function synchSalesAndInvoices()
    {
        $this->dispatchTableSync(
            Client::class,
            Sale::class,
            SaleDetail::class,
            Invoice::class,
            InvoiceDetail::class,
            Produit::class,
            Mouvement::class,
        );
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
        if ($keyword && ! empty($keyword)) {
            $dateRange = $this->parseKeyWordToDate($keyword);
            if (! $dateRange) {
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
        if (! $startDate && ! $endDate) {
            return null;
        } elseif (! $startDate && $endDate) {
            // start date = end date - 1 month
            $startDate = Carbon::parse($endDate)->subMonth()->startOfDay();
        } elseif ($startDate && ! $endDate) {
            // end date = start date + 1 month
            $endDate = Carbon::parse($startDate)->addMonth()->endOfDay();
        }
        // check dates format
        try {
            $startDate = Carbon::parse($startDate)->startOfDay();
            $endDate = Carbon::parse($endDate)->endOfDay();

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
