<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BrandingColor;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BrandingColorController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for BrandingColor table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(BrandingColor::class);
        }
        // log audit
        \App\Jobs\LogAuditJob::dispatch(
            Auth::id(),
            'access',
            BrandingColor::class,
            null,
            null,
            null,
            request()->url(),
            request()->method(),
        );
    }
    public function index()
    {
        try {
            $branding = BrandingColor::first();
            return response()->json([
                'status' => 200,
                'data' => $branding,
                'message' => 'BrandingColor récupéré avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération des BrandingColor.",
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $branding = BrandingColor::find($id);
            if (! $branding) {
                return response()->json([
                    'status' => 404,
                    'message' => 'BrandingColor non trouvé.',
                ], 404);
            }

            return response()->json([
                'status' => 200,
                'data' => $branding,
                'message' => 'BrandingColor récupéré avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération du BrandingColor.",
            ], 500);
        }
    }

    public function storeOrUpdate(Request $request)
    {
        try {
            $data = $request->validate([
                'primary_color' => 'nullable|string',
                'secondary_color' => 'nullable|string',
                'success_color' => 'nullable|string',
                'error_color' => 'nullable|string',
                'btn_color' => 'nullable|string',
                'table_row_color' => 'nullable|string',
                'synced' => 'nullable|boolean',
                'is_deleted' => 'nullable|boolean',
            ]);

            $branding = BrandingColor::first();
            if ($branding) {
                $oldData = [];
                $newData = [];
                foreach ($data as $key => $value) {
                    $oldData[$key] = $branding->$key;
                    $newData[$key] = $value;
                }
                $branding->update($data);
                $statusCode = 200;
                $message = 'BrandingColor mis à jour avec succès.';

                // log audit
                \App\Jobs\LogAuditJob::dispatch(
                    Auth::id(),
                    'update',
                    BrandingColor::class,
                    $branding->id,
                    $oldData,
                    $newData,
                    request()->url(),
                    request()->method(),
                );
            } else {
                $data['saved_code'] = uniqid('brac_');
                $branding = BrandingColor::create($data);
                $statusCode = 201;
                $message = 'BrandingColor créé avec succès.';

                // log audit               
                \App\Jobs\LogAuditJob::dispatch(
                    Auth::id(),
                    'create',
                    BrandingColor::class,
                    $branding->id,
                    null,
                    $branding,
                    request()->url(),
                    request()->method(),
                );
            }

            return response()->json([
                'status' => 200,
                'data' => $branding,
                'message' => $message,
            ], $statusCode);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de l'enregistrement des données de BrandingColor.",
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $branding = BrandingColor::find($id);
            if (! $branding) {
                return response()->json([
                    'status' => 404,
                    'message' => 'BrandingColor non trouvé.',
                ], 404);
            }

            // mark as deleted if the column exists, otherwise delete
            if (array_key_exists('is_deleted', $branding->getAttributes())) {
                $branding->is_deleted = true;
                $branding->save();
            } else {
                $branding->update(['is_deleted' => 1, 'synced' => 0]);
            }

            return response()->json([
                'status' => 200,
                'message' => 'BrandingColor supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de la suppression du BrandingColor.",
            ], 500);
        }
    }
}
