<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class InternalUserController extends Controller
{
    public function show(int $id): JsonResponse
    {
        $user = User::find($id);
        if (! $user) {
            return ApiResponse::error('Utilisateur introuvable.', 404);
        }

        return ApiResponse::success(['user' => $user->toApiArray()]);
    }

    public function batch(Request $request): JsonResponse
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));

        if ($ids === []) {
            return ApiResponse::success(['users' => []]);
        }

        $users = User::whereIn('id', $ids)->get()->keyBy('id')->map(fn (User $u) => $u->toApiArray());

        return ApiResponse::success(['users' => $users]);
    }

    public function storeWorker(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
            'statut' => ['nullable', 'in:actif,suspendu'],
        ], [
            'email.unique' => 'Cet email est déjà utilisé.',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422, $validator->errors()->toArray());
        }

        $data = $validator->validated();

        $user = User::create([
            'nom' => trim($data['nom']),
            'email' => trim($data['email']),
            'telephone' => isset($data['telephone']) ? trim($data['telephone']) : '',
            'adresse' => '',
            'mot_de_passe' => $data['password'],
            'role' => 'ouvrier',
            'statut' => $data['statut'] ?? 'actif',
        ]);

        return ApiResponse::success(['user' => $user->toApiArray()], 'Compte ouvrier créé.', 201);
    }

    public function updateWorker(Request $request, int $id): JsonResponse
    {
        $user = User::where('id', $id)->where('role', 'ouvrier')->first();
        if (! $user) {
            return ApiResponse::error('Compte ouvrier introuvable.', 404);
        }

        $validator = Validator::make($request->all(), [
            'nom' => ['required', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6'],
            'statut' => ['nullable', 'in:actif,suspendu'],
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422, $validator->errors()->toArray());
        }

        $user->nom = trim((string) $request->input('nom'));
        $user->telephone = trim((string) $request->input('telephone', ''));

        if ($request->filled('statut')) {
            $user->statut = $request->input('statut');
            if ($user->statut === 'suspendu') {
                $user->tokens()->delete();
            }
        }

        $password = (string) $request->input('password', '');
        if ($password !== '') {
            $user->mot_de_passe = $password;
        }

        $user->save();

        return ApiResponse::success(['user' => $user->toApiArray()], 'Compte ouvrier mis à jour.');
    }

    public function destroyWorker(int $id): JsonResponse
    {
        $user = User::where('id', $id)->where('role', 'ouvrier')->first();
        if (! $user) {
            return ApiResponse::error('Compte ouvrier introuvable.', 404);
        }

        $user->tokens()->delete();
        $user->delete();

        return ApiResponse::success(null, 'Compte ouvrier supprimé.');
    }

    public function clientStats(): JsonResponse
    {
        return ApiResponse::success([
            'clients' => User::where('role', 'client')->count(),
        ]);
    }
}
