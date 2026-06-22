<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StoreOrUpdateProduitApi extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'purchase_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:1',
            'user_id' => 'required|exists:users,id',
            'category_id' => 'required|exists:categories,id',
            'famille_id' => 'required|exists:familles,id',
            'supplyer_id' => 'nullable|exists:supplyers,id',
            'unit' => 'required|string|max:50',
            'seuil' => 'nullable|integer|min:0',
        ];
        if ($this->method() == "POST") {
            $rules += [
                'code' => 'nullable|string|max:100|unique:produits,code',
                'barcode' => 'nullable|string|max:100|unique:produits,barcode',
            ];
        }
        if ($this->method() == "PUT") {
            $rules += [
                'code' => ['nullable', 'string', 'max:255', Rule::unique('produits', 'code')->ignore($this->id, 'id')],
                'barcode' => ['nullable', 'numeric', 'digits:8', Rule::unique('produits', 'barcode')->ignore($this->id, 'id')],
            ];
        }

        return $rules;
    }
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du produit est obligatoire.',
            'code.unique' => 'Le code du produit doit être unique.',
            'price.required' => 'Le prix du produit est obligatoire.',
            'price.numeric' => 'Le prix du produit doit être un nombre.',
            'stock.required' => 'Le stock du produit est obligatoire.',
            'stock.integer' => 'Le stock du produit doit être un entier.',
            'category_id.required' => 'La catégorie du produit est obligatoire.',
            'category_id.exists' => 'La catégorie sélectionnée est invalide.',
            'famille_id.required' => 'La famille du produit est obligatoire.',
            'famille_id.exists' => 'La famille sélectionnée est invalide.',
            'unit.required' => "L'unité du produit est obligatoire.",
            'barcode.unique' => 'Le code-barres doit être unique.',
        ];
    }
    public function failedValidation(Validator $validator)
    {
        Log::error('Validation failed', [
            'errors' => $validator->errors()->all(),
            'input' => $this->all(),
        ]);
        return  response()->json([
            'status' => 422,
            'errors' => $validator->errors(),
            'message' => 'La validation a échoué.',
        ], 422);
    }
}
