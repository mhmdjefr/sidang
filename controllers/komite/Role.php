<?php

class Role
{
    private $model;
    private $load;

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model('Role');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $mode = (string) ($_GET['mode'] ?? 'list');
        if (!in_array($mode, ['list', 'create', 'modules', 'module-create', 'module-edit'], true)) {
            $mode = 'list';
        }
        if (in_array($mode, ['create', 'module-create'], true)) {
            $this->requirePermission('create');
            if ($mode === 'create'
                && $this->model->getAccountAuthorityLevel($_SESSION['user_id'] ?? 0) <= 1) {
                $this->redirect('warning', 'Level otoritas akun Anda tidak memungkinkan pembuatan role baru.');
            }
        } elseif ($mode === 'module-edit') {
            $this->requirePermission('update');
        }

        $matrix = $this->model->getAccessMatrix();
        $selectedModule = null;
        if ($mode === 'module-edit') {
            $moduleId = $this->validatedId($_GET['module_id'] ?? null);
            foreach ($matrix['modules'] as $module) {
                if ($moduleId !== null && (int) $module['id'] === $moduleId) {
                    $selectedModule = $module;
                    break;
                }
            }
            if ($selectedModule === null) {
                $this->redirect('warning', 'Modul yang dipilih tidak ditemukan.', 'modules');
            }
        }

        $this->renderPage($mode, $matrix, null, [], $selectedModule);
    }

    public function detail($id)
    {
        $this->renderRole($id, 'detail');
    }

    public function edit($id)
    {
        $this->requirePermission('update');
        $roleId = $this->validatedId($id);
        if ($roleId === null) {
            $this->redirect('danger', 'Role yang dipilih tidak valid.');
        }

        $this->preventSelfRoleMutation($roleId);
        $this->preventHigherRoleMutation($roleId);
        $this->renderRole($roleId, 'edit');
    }

    public function store()
    {
        if (($_POST['entity'] ?? 'role') === 'module') {
            try {
                $label = $this->model->createModule(
                    $_POST['module'] ?? '',
                    $_POST['label'] ?? '',
                    $_POST['section'] ?? ''
                );
            } catch (InvalidArgumentException $e) {
                $this->redirect('warning', $e->getMessage(), 'module-create');
            } catch (Throwable $e) {
                error_log('Gagal membuat modul akses: ' . $e->getMessage());
                $this->redirect('danger', 'Modul gagal ditambahkan. Silakan coba kembali.', 'module-create');
            }

            $this->redirect('success', 'Modul ' . $label . ' berhasil ditambahkan.', 'modules');
        }

        $data = $this->readForm();
        if ($data === null) {
            $this->redirect('danger', 'Format data role tidak valid.');
        }
        $this->preventAuthorityLevel($data['authority_level'], 'create');
        $this->preventSelfAssignment($data['account_ids'], 'create');
        $this->preventHigherAccountAssignment($data['account_ids'], 'create');

        try {
            $roleLabel = $this->model->saveRole(
                null,
                $data['name'],
                $data['description'],
                $data['status'],
                $data['access_ids'],
                $data['account_ids'],
                $data['authority_level']
            );
        } catch (InvalidArgumentException $e) {
            $this->redirect('warning', $e->getMessage(), 'create');
        } catch (Throwable $e) {
            error_log('Gagal membuat role: ' . $e->getMessage());
            $this->redirect('danger', 'Role gagal dibuat. Silakan coba kembali.', 'create');
        }

        $this->redirect('success', 'Role ' . $roleLabel . ' berhasil dibuat.');
    }

    public function update($id)
    {
        $roleId = $this->validatedId($id);
        if ($roleId === null) {
            $this->redirect('danger', 'Role yang dipilih tidak valid.');
        }

        if (($_POST['entity'] ?? 'role') === 'module') {
            try {
                $label = $this->model->updateModule(
                    $roleId,
                    $_POST['module'] ?? '',
                    $_POST['label'] ?? '',
                    $_POST['section'] ?? ''
                );
            } catch (InvalidArgumentException $e) {
                $this->redirect('warning', $e->getMessage(), 'module-edit', $roleId);
            } catch (Throwable $e) {
                error_log('Gagal memperbarui katalog modul: ' . $e->getMessage());
                $this->redirect('danger', 'Modul gagal diperbarui. Silakan coba kembali.', 'module-edit', $roleId);
            }

            $this->redirect('success', 'Modul ' . $label . ' berhasil diperbarui.', 'modules');
        }

        $this->preventSelfRoleMutation($roleId);
        $this->preventHigherRoleMutation($roleId);
        $data = $this->readForm();
        if ($data === null) {
            $this->redirect('danger', 'Format data role tidak valid.', 'edit', $roleId);
        }
        $this->preventAuthorityLevel($data['authority_level'], 'edit', $roleId);
        $this->preventSelfAssignment($data['account_ids'], 'edit', $roleId);
        $this->preventHigherAccountAssignment($data['account_ids'], 'edit', $roleId);

        try {
            $roleLabel = $this->model->saveRole(
                $roleId,
                $data['name'],
                $data['description'],
                $data['status'],
                $data['access_ids'],
                $data['account_ids'],
                $data['authority_level']
            );
        } catch (InvalidArgumentException $e) {
            $this->redirect('warning', $e->getMessage(), 'edit', $roleId);
        } catch (Throwable $e) {
            error_log('Gagal memperbarui role: ' . $e->getMessage());
            $this->redirect('danger', 'Role gagal diperbarui. Silakan coba kembali.', 'edit', $roleId);
        }

        $this->redirect('success', 'Role ' . $roleLabel . ' berhasil diperbarui.');
    }

    public function status($id)
    {
        $roleId = $this->validatedId($id);
        if ($roleId === null) {
            $this->redirect('danger', 'Role yang dipilih tidak valid.');
        }
        $this->preventSelfRoleMutation($roleId);
        $this->preventHigherRoleMutation($roleId);

        try {
            $status = $this->model->setRoleStatus($roleId, $_POST['status'] ?? '');
        } catch (InvalidArgumentException $e) {
            $this->redirect('warning', $e->getMessage());
        } catch (Throwable $e) {
            error_log('Gagal mengubah status role: ' . $e->getMessage());
            $this->redirect('danger', 'Status role gagal diperbarui. Silakan coba kembali.');
        }

        $message = $status === 'aktif'
            ? 'Role berhasil diaktifkan.'
            : 'Role dinonaktifkan. Akun yang memakai role ini tidak lagi memperoleh izinnya.';
        $this->redirect('success', $message);
    }

    public function delete($id)
    {
        $roleId = $this->validatedId($id);
        if ($roleId === null) {
            $this->redirect('danger', 'Role yang dipilih tidak valid.');
        }
        $this->preventSelfRoleMutation($roleId);
        $this->preventHigherRoleMutation($roleId);

        try {
            $roleLabel = $this->model->deleteRole($roleId);
        } catch (InvalidArgumentException $e) {
            $this->redirect('warning', $e->getMessage());
        } catch (Throwable $e) {
            error_log('Gagal menghapus role: ' . $e->getMessage());
            $this->redirect('danger', 'Role gagal dihapus. Silakan coba kembali.');
        }

        $this->redirect('success', 'Role ' . $roleLabel . ' berhasil dihapus.');
    }

    private function renderRole($id, $mode)
    {
        $roleId = $this->validatedId($id);
        if ($roleId === null) {
            $this->redirect('danger', 'Role yang dipilih tidak valid.');
        }

        $matrix = $this->model->getAccessMatrix();
        $selectedRole = null;
        foreach ($matrix['roles'] as $role) {
            if ((int) $role['id'] === $roleId) {
                $selectedRole = $role;
                break;
            }
        }
        if ($selectedRole === null) {
            $this->redirect('warning', 'Role yang dipilih tidak ditemukan.');
        }

        $accounts = $selectedRole['is_builtin']
            ? []
            : $this->model->getAccountsForRole($roleId);
        $this->renderPage($mode, $matrix, $selectedRole, $accounts);
    }

    private function renderPage($mode, $matrix = null, $selectedRole = null, array $accounts = [], $selectedModule = null)
    {
        if ($matrix === null) {
            $matrix = $this->model->getAccessMatrix();
        }
        if ($mode === 'create') {
            $accounts = $this->model->getAccountsForRole();
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $currentAccountId = (int) ($_SESSION['user_id'] ?? 0);
        $currentAccountRoleIds = $this->model->getAssignedRoleIds($currentAccountId);
        $currentAccountAuthorityLevel = $this->model->getAccountAuthorityLevel($currentAccountId);
        $protectedRoleIds = $this->model->getRoleIdsWithAccountsAtOrAboveAuthorityLevel(
            $currentAccountAuthorityLevel
        );
        $manageableRoleIds = [];
        foreach ($matrix['roles'] as $role) {
            $roleId = (int) $role['id'];
            if ((int) $role['authority_level'] < $currentAccountAuthorityLevel
                && !in_array($roleId, $protectedRoleIds, true)) {
                $manageableRoleIds[] = $roleId;
            }
        }

        $search  = trim($_GET['q'] ?? '');
        $filter  = trim($_GET['filter'] ?? '');
        $perPage = 10;

        $visibleRoles = array_values(array_filter(
            $matrix['roles'],
            static function ($role) use ($currentAccountRoleIds) {
                return !in_array((int) $role['id'], $currentAccountRoleIds, true);
            }
        ));

        $totalAktif = count(array_filter($visibleRoles, static function ($role) {
            return ($role['status'] ?? '') === 'aktif';
        }));

        $filteredRoles = array_values(array_filter($visibleRoles, static function ($role) use ($search, $filter) {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(
                    ($role['nama'] ?? '') . ' ' . ($role['nama_tampilan'] ?? '') . ' ' . ($role['deskripsi'] ?? '')
                );
                if (mb_strpos($haystack, $needle) === false) {
                    return false;
                }
            }

            if ($filter === 'aktif' || $filter === 'nonaktif') {
                return ($role['status'] ?? '') === $filter;
            }
            if ($filter === 'bawaan') {
                return !empty($role['is_builtin']);
            }
            if ($filter === 'kustom') {
                return empty($role['is_builtin']);
            }

            return true;
        }));

        $total       = count($filteredRoles);
        $totalPages  = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $rows        = array_slice($filteredRoles, ($currentPage - 1) * $perPage, $perPage);

        $this->load->view('views/komite/role/index.php', [
            'slug' => 'komite/role',
            'menuKey' => 'komite',
            'breadcrumb' => 'Manajemen Role',
            'matrix' => $matrix,
            'rows' => $rows,
            'search' => $search,
            'filter' => $filter,
            'total' => $total,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'totalAktif' => $totalAktif,
            'selectedRole' => $selectedRole,
            'roleMode' => $mode,
            'accounts' => $accounts,
            'selectedModule' => $selectedModule,
            'currentAccountId' => $currentAccountId,
            'currentAccountRoleIds' => $currentAccountRoleIds,
            'currentAccountAuthorityLevel' => $currentAccountAuthorityLevel,
            'manageableRoleIds' => $manageableRoleIds,
            'isSelfAssignedRole' => $selectedRole !== null
                && in_array((int) $selectedRole['id'], $currentAccountRoleIds, true),
            'permissions' => [
                'create' => AccessControl::allows($_SESSION['user_id'] ?? 0, $_SESSION['user_tipe'] ?? '', 'komite/role', 'create'),
                'update' => AccessControl::allows($_SESSION['user_id'] ?? 0, $_SESSION['user_tipe'] ?? '', 'komite/role', 'update'),
                'delete' => AccessControl::allows($_SESSION['user_id'] ?? 0, $_SESSION['user_tipe'] ?? '', 'komite/role', 'delete'),
            ],
            'flash' => $flash,
        ]);
    }

    private function preventSelfRoleMutation($roleId)
    {
        $accountId = (int) ($_SESSION['user_id'] ?? 0);
        if (in_array((int) $roleId, $this->model->getAssignedRoleIds($accountId), true)) {
            $this->redirect(
                'warning',
                'Akun Anda menggunakan role ini. Untuk mencegah perubahan hak akses sendiri, perubahan harus dilakukan dari akun lain yang tidak memakai role tersebut.',
                'detail',
                $roleId
            );
        }
    }

    private function preventHigherRoleMutation($roleId)
    {
        if (!$this->model->canManageRole($_SESSION['user_id'] ?? 0, $roleId)) {
            $this->redirect(
                'warning',
                'Anda hanya dapat mengelola role dengan otoritas lebih rendah yang tidak digunakan akun setara atau lebih tinggi.'
            );
        }
    }

    private function preventAuthorityLevel($authorityLevel, $mode, $roleId = null)
    {
        $currentLevel = $this->model->getAccountAuthorityLevel($_SESSION['user_id'] ?? 0);
        if ((int) $authorityLevel >= $currentLevel) {
            $this->redirect(
                'warning',
                'Level otoritas role harus lebih rendah daripada level otoritas akun Anda.',
                $mode,
                $roleId
            );
        }
    }

    private function preventHigherAccountAssignment(array $accountIds, $mode, $roleId = null)
    {
        $currentLevel = $this->model->getAccountAuthorityLevel($_SESSION['user_id'] ?? 0);
        foreach ($accountIds as $accountId) {
            if ($this->model->getAccountAuthorityLevel($accountId) >= $currentLevel) {
                $this->redirect(
                    'warning',
                    'Role hanya dapat diberikan kepada akun dengan otoritas lebih rendah daripada akun Anda.',
                    $mode,
                    $roleId
                );
            }
        }
    }

    private function preventSelfAssignment(array $accountIds, $mode, $roleId = null)
    {
        $accountId = (int) ($_SESSION['user_id'] ?? 0);
        if (in_array($accountId, $accountIds, true)) {
            $this->redirect(
                'warning',
                'Anda tidak dapat menetapkan role kustom ke akun sendiri.',
                $mode,
                $roleId
            );
        }
    }

    private function requirePermission($permission)
    {
        if (!AccessControl::allows(
            $_SESSION['user_id'] ?? 0,
            $_SESSION['user_tipe'] ?? '',
            'komite/role',
            $permission
        )) {
            renderForbidden('Role Anda belum diberikan izin untuk tindakan ini.');
        }
    }

    private function readForm()
    {
        $rawAccessIds = $_POST['akses_ids'] ?? [];
        $rawAccountIds = $_POST['akun_ids'] ?? [];
        $authorityLevel = filter_var($_POST['authority_level'] ?? null, FILTER_VALIDATE_INT);
        if (!is_array($rawAccessIds) || !is_array($rawAccountIds)) {
            return null;
        }
        if ($authorityLevel === false || $authorityLevel < 1 || $authorityLevel > 100) {
            return null;
        }

        $accessIds = $this->readIds($rawAccessIds);
        $accountIds = $this->readIds($rawAccountIds);
        if ($accessIds === null || $accountIds === null) {
            return null;
        }

        return [
            'name' => $_POST['nama'] ?? '',
            'description' => $_POST['deskripsi'] ?? '',
            'status' => $_POST['status'] ?? '',
            'access_ids' => $accessIds,
            'account_ids' => $accountIds,
            'authority_level' => (int) $authorityLevel,
        ];
    }

    private function readIds(array $values)
    {
        $ids = [];
        foreach ($values as $value) {
            $validated = filter_var($value, FILTER_VALIDATE_INT);
            if ($validated === false || $validated === null || $validated < 1) {
                return null;
            }
            $ids[] = (int) $validated;
        }
        return array_values(array_unique($ids));
    }

    private function validatedId($id)
    {
        $roleId = filter_var($id, FILTER_VALIDATE_INT);
        return $roleId === false || $roleId === null || $roleId < 1 ? null : (int) $roleId;
    }

    private function redirect($type, $message, $mode = null, $roleId = null)
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
        $url = BASE_URL . '/komite/role';
        if ($mode === 'create') {
            $url .= '?mode=create';
        } elseif ($mode === 'modules') {
            $url .= '?mode=modules';
        } elseif ($mode === 'module-create') {
            $url .= '?mode=module-create';
        } elseif ($mode === 'module-edit' && $roleId !== null) {
            $url .= '?mode=module-edit&module_id=' . (int) $roleId;
        } elseif ($mode !== null && $roleId !== null) {
            $url .= '/' . (int) $roleId . '/' . rawurlencode($mode);
        }
        header('Location: ' . $url);
        exit();
    }
}
