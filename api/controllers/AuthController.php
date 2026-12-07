<?php
/**
 * Contrôleur d'authentification et de profil utilisateur.
 */

class AuthController
{
    public static function login(): void
    {
        $body = Validator::getJsonBody();
        $email = Validator::cleanString($body['email'] ?? '', 150);
        $password = (string)($body['password'] ?? '');

        if (!Validator::isValidEmail($email) || $password === '') {
            Response::error('Veuillez saisir un email valide et votre mot de passe.', 422);
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            Response::error('Email ou mot de passe incorrect.', 401);
        }

        if ($user['statut'] !== 'actif') {
            Response::error('Votre compte est suspendu. Contactez l\'administrateur.', 403);
        }

        $sessionUser = Auth::loginUser($user);
        Response::success(['user' => $sessionUser], 'Connexion réussie.');
    }

    public static function register(): void
    {
        $body = Validator::getJsonBody();
        $nom = Validator::cleanString($body['nom'] ?? '', 100);
        $email = Validator::cleanString($body['email'] ?? '', 150);
        $telephone = Validator::cleanString($body['telephone'] ?? '', 30);
        $adresse = Validator::cleanString($body['adresse'] ?? '', 255);
        $password = (string)($body['password'] ?? '');
        $password2 = $body['password2'] ?? null;

        $errors = [];
        if ($nom === '') {
            $errors['nom'] = 'Le nom complet est obligatoire.';
        }
        if (!Validator::isValidEmail($email)) {
            $errors['email'] = 'Adresse email invalide.';
        }
        if (mb_strlen($password) < 6) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 6 caractères.';
        }
        if ($password2 !== null && $password !== (string)$password2) {
            $errors['password2'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if (!empty($errors)) {
            Response::error(reset($errors), 422, $errors);
        }

        $userModel = new User();
        if ($userModel->emailExists($email)) {
            Response::error('Cet email est déjà utilisé.', 422, ['email' => 'Cet email est déjà utilisé.']);
        }

        $userId = $userModel->create([
            'nom'       => $nom,
            'email'     => $email,
            'telephone' => $telephone,
            'adresse'   => $adresse,
            'password'  => $password,
            'role'      => 'client',
            'statut'    => 'actif',
        ]);

        $created = $userModel->findById($userId);
        $sessionUser = Auth::loginUser($created);

        Response::success(['user' => $sessionUser], 'Compte créé avec succès.', 201);
    }

    public static function logout(): void
    {
        Auth::logout();
        Response::success(null, 'Déconnexion réussie.');
    }

    public static function me(): void
    {
        $user = Auth::requireAuth();
        Response::success(['user' => $user]);
    }

    public static function updateProfile(): void
    {
        $currentUser = Auth::requireAuth();
        $body = Validator::getJsonBody();

        $nom = Validator::cleanString($body['nom'] ?? '', 100);
        $telephone = Validator::cleanString($body['telephone'] ?? '', 30);
        $adresse = Validator::cleanString($body['adresse'] ?? '', 255);
        $password = (string)($body['password'] ?? '');

        if ($nom === '') {
            Response::error('Le nom est obligatoire.', 422);
        }
        if ($password !== '' && mb_strlen($password) < 6) {
            Response::error('Le nouveau mot de passe doit contenir au moins 6 caractères.', 422);
        }

        $userModel = new User();
        $userModel->updateProfile($currentUser['id'], [
            'nom'       => $nom,
            'telephone' => $telephone,
            'adresse'   => $adresse,
            'password'  => $password,
        ]);

        $updated = $userModel->findById($currentUser['id']);
        $_SESSION['user'] = $updated;

        Response::success(['user' => $updated], 'Profil mis à jour avec succès.');
    }
}
