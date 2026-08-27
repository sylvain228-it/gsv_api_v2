<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthApiController extends Controller
{
    use ApiAppUtilityTrait;

    public function getUserInfo()
    {
        try {
            $user = User::find(Auth::id());
            $user->getAllPermissions();
            $data = [
                'status' => 200,
                'userData' => $user,
                'message' => 'Success',
            ];

            // Retournez la réponse JSON avec le bon en-tête
            return response()->json($data, 200);
        } catch (Exception $e) {
            $jsonData = [
                'status' => 500,
                'error' => $e->getMessage(),
                'message' => "Error ! Quelques choses s'est mal passées.",
            ];

            // Retournez la réponse JSON avec le bon en-tête
            return response()->json($jsonData, 500);
        }
    }

    public function login(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'login' => ['required', 'string', 'max:20'],
                'password' => ['required'],
            ], [
                'login.required' => "L'indentifiant est obligatoir",
                'password.required' => 'Mot de passe est obligatoire',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'validation_errors' => $validator->messages(),
                ], 422);
            }
            $loginInput = $request->input('login');

            // Si téléphone (local ou international)
            if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
                $user = User::where('email', $loginInput)->first();
            }
            // Si téléphone (local ou international)
            else {
                $user = User::where('phone', $loginInput)->first();
            }

            if (! $user || ! password_verify($request->password, $user->password)) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Indentifiant ou mot de passe incorrect',
                ], 401);
            } else {
                $token = $user->createToken('Gsv_'.$user->name.'_token')->plainTextToken;
                $user->getAllPermissions();

                return response()->json([
                    'status' => 200,
                    'token' => $token,
                    'userData' => $user,
                    'message' => 'Connexion réussite',
                ], 200);
            }
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
                'message' => "Error, quelques choses s'est mal passées",
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            // Récupérer l'utilisateur authentifié
            $user = $request->user();

            // Révoquer uniquement le token actuel
            $token = $user->currentAccessToken();
            if ($token) {
                $token->delete();
            }

            return response()->json(['status' => 200, 'message' => 'Success'], 200);
        } catch (Exception $e) {
            $data = [
                'status' => 500,
                'error' => 'Error'.$e->getMessage(),
                'message' => "Quelques choses s'est mal passées!",
            ];

            return response()->json($data, 500);
        }
    }

    public function changePassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'old_password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:6'],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'validation_errors' => $validator->messages(),
                ], 422);
            }

            $user = User::find(Auth::id());
            if (! $user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Utilisateur introuvable',
                ], 404);
            }

            if (! Hash::check($request->old_password, $user->password)) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Ancien mot de passe incorrect',
                ], 400);
            }

            $user->password = password_hash($request->new_password, PASSWORD_BCRYPT);
            $user->synced = 0;
            $user->save();
            $this->dispatchTableSync(User::class);
            // Ne jamais consigner le mot de passe (ni son hash) dans l'audit —
            // seul le fait qu'il a changé est pertinent.
            LogAuditJob::dispatch(
                Auth::id(),
                'update',
                User::class,
                $user->id,
                ['password' => '[hidden]'],
                ['password' => '[changed]'],
                request()->url(),
                request()->method(),
            );

            return response()->json([
                'status' => 200,
                'message' => 'Mot de passe modifié avec succès',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => $e->getMessage(),
                'message' => "Error, quelques choses s'est mal passées",
            ], 500);
        }
    }
}
