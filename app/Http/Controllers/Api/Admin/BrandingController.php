<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BrandingInfo;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BrandingController extends Controller
{
    use \App\Traits\ApiAppUtilityTrait;
    /**
     * Upload files de branding (logo et icône)
     * Les fichiers sont d'abord stockés en tmp, puis enregistrés dans storage
     * après confirmation pour la synchronisation
     */
    public function uploadBranding(Request $request)
    {
        try {
            $request->validate([
                'logo' => 'nullable|image|mimes:png,jpg,jpeg,gif,webp|max:5120',
                'icon' => 'nullable|image|mimes:png,jpg,jpeg,gif,webp|max:5120',
            ]);

            $updated = false;
            $paths = [
                'logo' => null,
                'icon' => null,
            ];

            // Traiter le logo
            // if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            //     $logoFile = $request->file('logo');
            //     $timestamp = time();

            //     // Stocker en tmp
            //     $tmpPath = $this->storeInTemp($logoFile, "brand_logo_tmp_{$timestamp}.png");

            //     // Déplacer vers storage permanent
            //     $logoStoragePath = $this->moveToStorage($tmpPath, 'branding/logo.png');

            //     // Enregistrer en queue pour sync
            //     $this->enqueueForSync('logo', $logoStoragePath);

            //     $paths['logo'] = $logoStoragePath;
            //     $updated = true;
            // }

            // // Traiter l'icône (512x512 max)
            // if ($request->hasFile('icon') && $request->file('icon')->isValid()) {
            //     $iconFile = $request->file('icon');
            //     $timestamp = time();

            //     // Stocker en tmp
            //     $tmpPath = $this->storeInTemp($iconFile, "brand_icon_tmp_{$timestamp}.png");

            //     // Déplacer vers storage permanent
            //     $iconStoragePath = $this->moveToStorage($tmpPath, 'branding/icon.png');

            //     // Enregistrer en queue pour sync
            //     $this->enqueueForSync('icon', $iconStoragePath);

            //     $paths['icon'] = $iconStoragePath;
            //     $updated = true;
            // }

            if (!$updated) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Aucun fichier valide fourni',
                    'error' => 'Au moins un fichier (logo ou icône) est requis',
                ], 400);
            }

            // Mettre à jour BrandingInfo
            $branding = BrandingInfo::first() ?? new BrandingInfo();
            if ($paths['logo']) {
                $branding->logo = $paths['logo'];
            }
            $branding->save();
            $this->dispatchTableSync(BrandingInfo::class);
            return response()->json([
                'status' => 200,
                'message' => 'Fichiers de branding uploadés avec succès',
                'data' => [
                    'logo_url' => $paths['logo'],
                    'icon_url' => $paths['icon'],
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Branding upload error: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'status' => 500,
                'message' => 'Erreur lors de l\'upload des fichiers',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Stocker le fichier dans un dossier temporaire
     * storage/app/private/branding/tmp/
     */
    private function storeInTemp($file, $filename)
    {
        try {
            // Créer le répertoire tmp s'il n'existe pas
            $tmpDir = 'branding/tmp';
            if (!Storage::disk('private')->exists($tmpDir)) {
                Storage::disk('private')->makeDirectory($tmpDir, 0755, true);
            }

            // Stocker le fichier en tmp
            $path = Storage::disk('private')->putFileAs(
                $tmpDir,
                $file,
                $filename,
                'private'
            );

            return storage_path("private/{$path}");
        } catch (\Exception $e) {
            Log::error('Error storing file in tmp: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Déplacer du dossier tmp vers le storage permanent (public)
     * storage/app/public/branding/
     */
    // private function moveToStorage($tmpPath, $finalPath)
    // {
    //     try {
    //         if (!file_exists($tmpPath)) {
    //             throw new \Exception("Fichier temporaire introuvable: {$tmpPath}");
    //         }

    //         // Créer le répertoire de destination s'il n'existe pas
    //         $dir = dirname($finalPath);
    //         if (!Storage::disk('public')->exists($dir)) {
    //             Storage::disk('public')->makeDirectory($dir, 0755, true);
    //         }

    //         // Lire le contenu du fichier temporaire
    //         $content = file_get_contents($tmpPath);
    //         if ($content === false) {
    //             throw new \Exception("Impossible de lire le fichier temporaire");
    //         }

    //         // Écrire dans le storage public
    //         $stored = Storage::disk('public')->put($finalPath, $content);
    //         if (!$stored) {
    //             throw new \Exception("Impossible de stocker le fichier en public");
    //         }

    //         // Supprimer le fichier temporaire
    //         @unlink($tmpPath);

    //         // Retourner l'URL publique
    //         return Storage::disk('public')->url($finalPath);
    //     } catch (Exception $e) {
    //         Log::error('Error moving file to storage: ' . $e->getMessage());
    //         throw $e;
    //     }
    // }

    /**
     * Enregistrer le fichier dans la queue de synchronisation
     */
    private function enqueueForSync($type, $filePath)
    {
        try {
            DB::table('branding_sync_queue')->insert([
                'type' => 'branding_' . $type,
                'file_path' => $filePath,
                'tmp_path' => null,
                'status' => 'pending',
                'device_id' => request()->header('Device-ID'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Could not enqueue for sync: ' . $e->getMessage());
            // Ne pas bloquer l'upload si la queue faillit
        }
    }

    /**
     * Récupérer les fichiers de branding avec queue de synchro
     */
    public function getBrandingWithSync()
    {
        try {
            $branding = BrandingInfo::first();

            $syncQueue = DB::table('branding_sync_queue')
                ->where('status', 'pending')
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'status' => 200,
                'message' => 'Branding et queue de sync récupérés',
                'data' => [
                    'branding' => $branding ? [
                        'id' => $branding->id,
                        'name' => $branding->name,
                        'logo' => $branding->logo,
                        'updated_at' => $branding->updated_at,
                    ] : null,
                    'sync_queue' => $syncQueue,
                    'sync_count' => $syncQueue->count(),
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Erreur lors de la récupération des données',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Marquer la synchro comme complétée
     */
    public function confirmSync(Request $request)
    {
        try {
            $request->validate([
                'sync_ids' => 'required|array',
                'sync_ids.*' => 'integer',
            ]);

            $updated = DB::table('branding_sync_queue')
                ->whereIn('id', $request->sync_ids)
                ->update([
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);

            return response()->json([
                'status' => 200,
                'message' => "{$updated} élément(s) de synchro marqué(s) comme complété(s)",
                'data' => [
                    'updated_count' => $updated,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Erreur lors de la confirmation de sync',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Nettoyer les fichiers temporaires (cron job)
     * Supprimer les fichiers tmp après 24h
     */
    public function cleanupTempFiles()
    {
        try {
            $tmpDir = storage_path('private/branding/tmp');

            if (!is_dir($tmpDir)) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Pas de fichiers temporaires à nettoyer',
                ], 200);
            }

            $files = scandir($tmpDir);
            $deleted = 0;
            $now = time();
            $maxAge = 86400; // 24 heures

            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }

                $filePath = $tmpDir . '/' . $file;
                $fileAge = $now - filemtime($filePath);

                if ($fileAge > $maxAge && @unlink($filePath)) {
                    $deleted++;
                    Log::info("Deleted temp file: {$file}");
                }
            }

            return response()->json([
                'status' => 200,
                'message' => "Nettoyage des fichiers temporaires complété",
                'data' => [
                    'deleted_count' => $deleted,
                ],
            ], 200);
        } catch (\Exception $e) {
            Log::error('Cleanup temp files error: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'message' => 'Erreur lors du nettoyage',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
