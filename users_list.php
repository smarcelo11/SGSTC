<?php
// users_list.php - Lista de usuarios (solo administradores)
declare(strict_types=1);

require_once __DIR__ . '/llave.php';
//require_once __DIR__ . '/token.php';
require_once __DIR__ . '/config.php';

//if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'director') {
//    header('Location: index.php?error=No tienes permiso');
//    exit;
//}

require_once __DIR__ . '/db.php';

// Obtener lista de usuarios
try {
    $stmt = $pdo->query("
        SELECT id, username, full_name, role, is_active, created_at
        FROM users
        ORDER BY id DESC
    ");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}

require_once __DIR__ . '/vistas/parte_superior.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-users mr-2 text-primary"></i> Usuarios del Sistema
        </h1>
        <a href="register_user.php" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-user-plus fa-sm text-white-50"></i> Nuevo Usuario
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Lista de Usuarios</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="usersTable" width="100%">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Nombre</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">No hay usuarios registrados</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td>
                                        <?php
                                        $roleBadge = [
                                            'admin' => 'badge-danger',
                                            'director' => 'badge-primary',
                                            'tecnico' => 'badge-warning',
                                            'empleado' => 'badge-success'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $roleBadge[$user['role']] ?? 'badge-secondary'; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['is_active']): ?>
                                            <span class="badge badge-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <a href="user_edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/vistas/parte_inferior.php';
require_once __DIR__ . '/session_watch.php';
?>