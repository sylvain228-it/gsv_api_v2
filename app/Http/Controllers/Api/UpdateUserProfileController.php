<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\LogAuditJob;
use App\Models\User;
use App\Traits\ApiAppUtilityTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class UpdateUserProfileController extends Controller
{
    //
    use ApiAppUtilityTrait;

    public function updateProfile(Request $request)
    {
        try {
            $userId = Auth::id();
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|integer',
                'name' => 'nullable|string|max:255',
                'email' => 'required|email|unique:users,email,'.$userId,
                'phone' => 'required|numeric|digits:8',
                'adresse' => 'nullable|string|max:255',
            ], [
                'email.unique' => 'Email existe déjà',
            ]);

            $phone = $this->normalizePhoneNumber(ltrim($request->phone));
            $validator->after(function ($validator) use ($phone, $userId) {
                if (User::where('phone', $phone)->whereNot('id', $userId)->exists()) {
                    $validator->errors()->add('phone', 'Ce numéro de téléphone est déjà utilisé.');
                }
            });

            if ($validator->fails()) {
                return response()->json(['status' => 422, 'errors' => $validator->errors()], 422);
            }
            if (User::find($userId)) {
                $user = User::find($userId);
                $oldValues = $user->only(['name', 'phone', 'email', 'adresse']);
                $user->name = $request->name;
                $user->phone = $phone;
                $user->email = $request->email;
                $user->adresse = $request->adresse;
                $user->synced = 0;
                $user->update();
                $this->dispatchTableSync(User::class);
                LogAuditJob::dispatch(
                    Auth::id(),
                    'update',
                    User::class,
                    $user->id,
                    $oldValues,
                    $user->only(['name', 'phone', 'email', 'adresse']),
                    request()->url(),
                    request()->method(),
                );

                return response()->json([
                    'status' => 200,
                    'userData' => $user,
                    'data' => $user,
                    'message' => 'Profile modifié avec succès',
                ], 200);
            }
        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => "Quelques choses s'est mal passés",
                'error' => 'error : '.$e->getMessage(),
            ], 500);
        }
    }
}
