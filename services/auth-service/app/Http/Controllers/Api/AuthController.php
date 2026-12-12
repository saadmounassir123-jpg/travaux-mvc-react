<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            'password2' => ['nullable', 'same:password'],
        ], [
            'nom.required' => 'Le nom complet est obligatoire.',
            'email.required' => 'Adresse email invalide.',
            'email.email' => 'Adresse email invalide.',
            'email.unique' => 'Cet email est déjà utilisé.',
            'password.required' => 'Le mot de passe doit contenir au moins 6 caractères.',
            'password.min' => 'Le mot de passe doit contenir au moins 6 caractères.',
            'password2.same' => 'Les deux mots de passe ne correspondent pas.',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $first = $validator->errors()->first();

            return ApiResponse::error($first, 422, $errors);
        }

        $data = $validator->validated();

        $user = User::create([
            'nom' => trim($data['nom']),
            'email' => trim($data['email']),
            'telephone' => isset($data['telephone']) ? trim($data['telephone']) : '',
            'adresse' => isset($data['adresse']) ? trim($data['adresse']) : '',
            'mot_de_passe' => $data['password'],
            'role' => 'client',
            'statut' => 'actif',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return ApiResponse::success([
            'user' => $user->toApiArray(),
            'token' => $token,
        ], 'Compte créé avec succès.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return ApiResponse::error('Veuillez saisir un email valide et votre mot de passe.', 422);
        }

        $email = trim((string) $request->input('email'));
        $password = (string) $request->input('password');

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->mot_de_passe)) {
            return ApiResponse::error('Email ou mot de passe incorrect.', 401);
        }

        if ($user->statut !== 'actif') {
            return ApiResponse::error('Votre compte est suspendu. Contactez l\'administrateur.', 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return ApiResponse::success([
            'user' => $user->toApiArray(),
            'token' => $token,
        ], 'Connexion réussie.');
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Déconnexion réussie.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'user' => $request->user()->toApiArray(),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nom' => ['required', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 6 caractères.',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422, $validator->errors()->toArray());
        }

        $user = $request->user();
        $user->nom = trim((string) $request->input('nom'));
        $user->telephone = trim((string) $request->input('telephone', ''));
        $user->adresse = trim((string) $request->input('adresse', ''));

        $password = (string) $request->input('password', '');
        if ($password !== '') {
            $user->mot_de_passe = $password;
        }

        $user->save();

        return ApiResponse::success([
            'user' => $user->toApiArray(),
        ], 'Profil mis à jour avec succès.');
    }
}
