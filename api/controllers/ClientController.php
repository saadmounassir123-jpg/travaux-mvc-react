<?php
/**
 * Contrôleur des clients (admin).
 */

class ClientController
{
    public static function index(): void
    {
        Auth::requireRole('admin');
        $userModel = new User();
        Response::success(['clients' => $userModel->getAllClients()]);
    }

    public static function toggleStatus(array $params): void
    {
        Auth::requireRole('admin');
        $id = (int)($params['id'] ?? 0);
        $userModel = new User();
        $updated = $userModel->toggleClientStatus($id);
        if (!$updated) {
            Response::error('Client introuvable.', 404);
        }

        $msg = $updated['statut'] === 'suspendu'
            ? 'Compte client suspendu.'
            : 'Compte client réactivé.';
        Response::success(['client' => $updated], $msg);
    }
}
