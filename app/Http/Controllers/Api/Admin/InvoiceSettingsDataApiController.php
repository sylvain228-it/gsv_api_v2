<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\InvoiceSetting;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class InvoiceSettingsDataApiController extends Controller
{
    use ApiAppUtilityTrait;

    public function index()
    {
        try {
            $invSettings = InvoiceSetting::first();

            return response()->json([
                'status' => 200,
                'data' => $invSettings,
                'message' => 'Invoice settings récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération des Invoice settingss.',
            ], 500);
        }
    }

    public function storeOrUpdate(Request $request)
    {
        // validate data
        $validator = Validator::make($request->all(), [
            'brand_info' => 'required|string',
            'brand_info_post' => 'nullable|string',
            'client_info' => 'nullable|string',
            'tva_applied' => 'nullable|boolean',
            'currency' => 'nullable|string',
            'footer_note' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'errors' => $validator->errors(),
                'message' => 'Validation des données échouée.',
            ], 422);
        }
        try {
            $data = $validator->validated();
            $inv = InvoiceSetting::first();
            if ($inv) {
                $oldValues = $inv->getAttributes();
                $data['synced'] = 0;
                $inv->fill($data);
                $inv->update();
                LogAuditJob::dispatch(
                    Auth::id(),
                    'update',
                    InvoiceSetting::class,
                    $inv->id,
                    $oldValues,
                    $inv,
                    request()->url(),
                    request()->method(),
                );
            } else {
                $data['saved_code'] = uniqid('invs_');
                $data['synced'] = 0;
                $invoiceSet = new InvoiceSetting;
                $invoiceSet->fill($data);
                $invoiceSet->save();
                LogAuditJob::dispatch(
                    Auth::id(),
                    'create',
                    InvoiceSetting::class,
                    $invoiceSet->id,
                    null,
                    $invoiceSet,
                    request()->url(),
                    request()->method(),
                );
            }
            $this->dispatchTableSync(InvoiceSetting::class);

            return response()->json([
                'status' => 200,
                'message' => 'Invoice settings enregistré avec succès.',
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => "Échec de l'enregistrement des données.",
            ], 500);
        }
    }
}
