<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\Cart;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

use function Symfony\Component\Clock\now;

class CartController extends Controller
{
    use ApiAppUtilityTrait;

    private function ensureAuthenticated()
    {
        if (! Auth::check()) {
            return response()->json([
                'status' => 401,
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        return null;
    }

    public function index()
    {
        if ($unauthorized = $this->ensureAuthenticated()) {
            return $unauthorized;
        }
        try {
            $carts = Cart::with(['user', 'client'])->where('is_deleted', 0)->orderByDesc('id')->get();

            return response()->json([
                'status' => 200,
                'data' => $carts,
                'message' => 'Liste du contenu panier récupérée avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Une erreur est survenue lors de la récupération du contenu panier.',
            ], 500);
        }
    }

    public function show(int $id)
    {
        if ($unauthorized = $this->ensureAuthenticated()) {
            return $unauthorized;
        }
        try {
            $cart = Cart::with(['user', 'client'])->where('is_deleted', 0)->find($id);
            if (! $cart) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Cart non trouvée',
                ], 404);
            }

            return response()->json([
                'status' => 200,
                'data' => $cart,
                'message' => 'Cart trouvé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Impossible de trouver le Cart.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        if ($unauthorized = $this->ensureAuthenticated()) {
            return $unauthorized;
        }
        try {
            // Vérifié avant la validation : sur un retry idempotent (même
            // saved_code), l'enregistrement existe déjà et ne doit pas être
            // recréé.
            $clientSavedCode = $request->input('saved_code');
            if ($clientSavedCode) {
                $existing = Cart::where('saved_code', $clientSavedCode)->first();
                if ($existing) {
                    return response()->json([
                        'status' => 201,
                        'message' => 'Cart créé avec succès.',
                    ], 201);
                }
            }

            $validator = Validator::make($request->all(), [
                'user_id' => 'required|integer|exists:users,id',
                'client_id' => 'nullable|integer|exists:clients,id',
                'content' => 'required|string',
                'discount' => 'nullable|numeric',
                'other_fees' => 'nullable|numeric',
                'other_fees_description' => 'nullable|string',
                'date' => 'nullable|string',
                'due_date' => 'nullable|string',
                'pay_type' => 'required|string',
                // Clé d'idempotence optionnelle générée par le client (offline-first).
                'saved_code' => 'nullable|string|max:191',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }

            $data = $validator->validated();
            unset($data['saved_code']);
            $data['saved_code'] = $clientSavedCode ?: uniqid('cat_');
            $data['created_at'] = $data['created_at'] ?? now();
            $cart = Cart::create($data);
            // log audit
            LogAuditJob::dispatch(
                Auth::id(),
                'create',
                Cart::class,
                $cart->id,
                null,
                $cart,
                request()->url(),
                request()->method(),
            );

            $this->dispatchTableSync(Cart::class);

            return response()->json([
                'status' => 201,
                'message' => 'Cart créé avec succès.',
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la création du Cart.',
            ], 500);
        }
    }

    public function update(Request $request, int $id)
    {
        if ($unauthorized = $this->ensureAuthenticated()) {
            return $unauthorized;
        }
        try {
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|integer|exists:users,id',
                'client_id' => 'nullable|integer|exists:clients,id',
                'content' => 'required|string',
                'discount' => 'nullable|numeric',
                'other_fees' => 'nullable|numeric',
                'other_fees_description' => 'nullable|string',
                'date' => 'nullable|string',
                'due_date' => 'nullable|string',
                'pay_type' => 'required|string',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'errors' => $validator->errors(),
                    'message' => 'Validation des données échouée.',
                ], 422);
            }
            $cart = Cart::where('is_deleted', 0)->find($id);
            if (! $cart) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Cart non trouvée',
                ], 404);
            }

            $oldVal = [];
            $newVal = [];
            foreach ($validator->validated() as $key => $value) {
                $oldVal[$key] = $cart->$key;
                $newVal[$key] = $value;
            }
            $cart->update($validator->validated() + ['synced' => 0]);
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                Cart::class,
                $cart->id,
                $oldVal,
                $newVal,
                request()->url(),
                request()->method(),
            );
            $this->dispatchTableSync(Cart::class);

            return response()->json([
                'status' => 200,
                'message' => 'Cart mis à jour avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la mise à jour du Cart.',
            ], 500);
        }
    }

    public function destroy(int $id)
    {
        if ($unauthorized = $this->ensureAuthenticated()) {
            return $unauthorized;
        }
        try {
            $cart = Cart::where('is_deleted', 0)->find($id);
            if (! $cart) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Cart non trouvée',
                ], 404);
            }
            LogAuditJob::dispatch(
                Auth::id(),
                'delete',
                Cart::class,
                $cart->id,
                $cart,
                null,
                request()->url(),
                request()->method(),
            );
            $cart->update(['is_deleted' => 1, 'synced' => 0]);
            $this->dispatchTableSync(Cart::class);

            return response()->json([
                'status' => 200,
                'message' => 'Cart supprimé avec succès.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => 'Error: '.$e->getMessage(),
                'message' => 'Échec de la suppression du Cart.',
            ], 500);
        }
    }
}
