<?php

class Notifikasi
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('Notifikasi');
    }

    public function index()
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $data = $this->model->getNotificationsForAccount($user['akun_id'], $user['profile'], 25);
        $this->jsonResponse([
            'ok'           => true,
            'unread_count' => $data['unread_count'],
            'total_count'  => $data['total_count'],
            'items'        => $data['items'],
        ]);
    }

    public function store()
    {
        $user = $this->requireAuthenticatedUser();
        if ($user === null) {
            return;
        }

        $action = trim((string) ($_POST['action'] ?? 'read'));

        if ($action === 'read_all') {
            $this->model->markAllAsRead($user['akun_id'], $user['profile']);
        } else {
            $notifKey = trim((string) ($_POST['notif_key'] ?? ''));
            if ($notifKey === '') {
                $this->jsonResponse(['ok' => false, 'error' => 'Kunci notifikasi tidak valid.'], 400);
                return;
            }
            $this->model->markAsRead($user['akun_id'], $notifKey);
        }

        $data = $this->model->getNotificationsForAccount($user['akun_id'], $user['profile'], 25);
        $this->jsonResponse([
            'ok'           => true,
            'unread_count' => $data['unread_count'],
            'total_count'  => $data['total_count'],
        ]);
    }

    private function requireAuthenticatedUser()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            $this->jsonResponse(['ok' => false, 'error' => 'Silakan login terlebih dahulu.'], 401);
            return null;
        }

        return [
            'akun_id' => (int) $akunId,
            'profile' => strtolower((string) ($_SESSION['user_tipe'] ?? '')),
        ];
    }

    private function jsonResponse(array $payload, $statusCode = 200)
    {
        http_response_code((int) $statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
