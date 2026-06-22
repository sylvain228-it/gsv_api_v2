<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BrandingInfo;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BrandingDataApiController extends Controller
{
    use ApiAppUtilityTrait;
    public function __construct()
    {
        // dispatch data synchronization job for BrandingInfo table
        if (strpos(request()->url(), env('LOCAL_PORT'))) {
            \App\Jobs\DataSynchronJob::dispatch(BrandingInfo::class);
        }
        // \App\Jobs\LogAuditJob::dispatch(
        //     Auth::id(),
        //     'access',
        //     BrandingInfo::class,
        //     null,
        //     null,
        //     null,
        //     request()->url(),
        //     request()->method(),
        // );
    }
    public function index()
    {
        try {
            $brandingData = BrandingInfo::first();
            return response()->json([
                'status' => 200,
                'data' => $brandingData,
                'message' => 'BrandingInfo récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Une erreur est survenue lors de la récupération des BrandingInfos.",
            ], 500);
        }
    }


    public function storeOrUpdate(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string',
                'activity' => 'nullable|string',
                'email' => 'nullable|email',
                'nif' => 'nullable|string',
                'agr' => 'nullable|string',
                'rccm' => 'nullable|string',
                'phone' => 'required|string',
                's_phone' => 'nullable|string',
                't_phone' => 'nullable|string',
                'fix' => 'nullable|string',
                'adresse' => 'required|string',
                's_adresse' => 'nullable|string',
                'bp' => 'nullable|string',
                'app_name' => 'nullable|string',
            ]);
            $brandingData = BrandingInfo::first();
            if ($brandingData) {
                $brandingData->fill($data);
                $brandingData->update();
                $statusCode = 200;
                $message = 'Branding Info mis à jour avec succès.';
            } else {
                $data['saved_code'] = uniqid('brai_');
                BrandingInfo::updateOrCreate(
                    ['phone' => $data['phone']], // si déjà existant
                    $data
                );
                $statusCode = 201;
                $message = 'Branding Info créé avec succès.';
            }

            return response()->json([
                'status' => $statusCode,
                'message' => $message,
            ], $statusCode);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: ' . $e->getMessage(),
                'message' => "Échec de l'enregistrement des données.",
            ], 500);
        }
    }
}
