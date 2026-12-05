<?php
// edit_ticket_tech.php - Gestión del ticket por parte del técnico (Diagnóstico)
declare(strict_types=1);

// 1. Configuración y seguridad
require_once __DIR__ . '/../../llave.php';
//require_once __DIR__ . '/../../token.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

// 2. Validar que sea técnico
$userRole = $_SESSION['role'] ?? 'empleado';
if (!in_array($userRole, ['tecnico', 'admin', 'director'])) {
    header('Location: ../../index.php?error=No tienes permiso');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$ticketId = (int) ($_GET['id'] ?? 0);

if ($ticketId <= 0) {
    header('Location: ../../my_assigned_tickets.php?error=ID no válido');
    exit;
}

// 3. Obtener datos del ticket y validar que esté asignado a este técnico
try {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = :id AND technician_id = :tech_id");
    $stmt->execute([':id' => $ticketId, ':tech_id' => $userId]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        header('Location: ../../my_assigned_tickets.php?error=Ticket no encontrado o no asignado a ti');
        exit;
    }
} catch (PDOException $e) {
    die('Error de BD: ' . $e->getMessage());
}

$message = '';
$messageType = '';

// 4. Procesar el Diagnóstico
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // --- PROCESAR DIAGNÓSTICO ---
    if ($_POST['action'] === 'save_diagnostico') {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            $message = 'Token CSRF inválido';
            $messageType = 'danger';
        } else {
            $diagnostico = trim($_POST['diagnostico'] ?? '');
            $serial = trim($_POST['serial'] ?? '');
            $modelo = trim($_POST['modelo'] ?? '');
            $tipo_equipo = trim($_POST['tipo_equipo'] ?? '');

            if (strlen($diagnostico) < 10) {
                $message = 'El diagnóstico debe tener al menos 10 caracteres.';
                $messageType = 'danger';
            } else {
                try {
                    // Guardar diagnóstico
                    $stmt = $pdo->prepare("
                        INSERT INTO diagnosticos (ticket_id, technician_id, equipo_serial, equipo_modelo, equipo_tipo, diagnosis, created_at) 
                        VALUES (:ticket_id, :tech_id, :serial, :modelo, :tipo, :diagnosis, NOW())
                    ");
                    $stmt->execute([
                        ':ticket_id' => $ticketId,
                        ':tech_id' => $userId,
                        ':serial' => $serial ?: null,
                        ':modelo' => $modelo ?: null,
                        ':tipo' => $tipo_equipo ?: null,
                        ':diagnosis' => $diagnostico
                    ]);

                    // Cambiar estado a "En Pruebas"
                    $stmt = $pdo->prepare("UPDATE tickets SET status = 'en_pruebas', estado_actual = 'En Pruebas', updated_at = NOW() WHERE id = :id");
                    $stmt->execute([':id' => $ticketId]);

                    // Auditoría
                    $audit = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, created_at) VALUES (:uid, 'diagnostico_ticket', :det, NOW())");
                    $audit->execute([':uid' => $userId, ':det' => "Diagnóstico y datos de equipo registrados para ticket #$ticketId"]);

                    $_SESSION['success_message'] = 'Diagnóstico guardado. El ticket pasó a estado "En Pruebas".';
                    header('Location: ../../my_assigned_tickets.php');
                    exit;

                } catch (PDOException $e) {
                    $message = 'Error al guardar: ' . $e->getMessage();
                    $messageType = 'danger';
                }
            }
        }
    }

    // --- PROCESAR PRUEBAS ---
    if ($_POST['action'] === 'save_pruebas') {
        $resultado = trim($_POST['resultado_prueba'] ?? '');
        $passed = (int) ($_POST['passed'] ?? 0); 

        if (strlen($resultado) < 5) {
            $message = 'Debe describir el resultado de las pruebas.';
            $messageType = 'danger';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO pruebas_funcionamiento (ticket_id, technician_id, result, passed, created_at) 
                    VALUES (:ticket_id, :tech_id, :result, :passed, NOW())
                ");
                $stmt->execute([
                    ':ticket_id' => $ticketId,
                    ':tech_id' => $userId,
                    ':result' => $resultado,
                    ':passed' => $passed
                ]);

                $nuevoEstado = ($passed === 1) ? 'listo_para_entrega' : 'en_diagnostico';
                $stmt = $pdo->prepare("UPDATE tickets SET status = :status, estado_actual = :estado, updated_at = NOW() WHERE id = :id");
                $stmt->execute([
                    ':status' => $nuevoEstado, 
                    ':estado' => ($passed === 1) ? 'Listo para Entrega' : 'En Diagnóstico', 
                    ':id' => $ticketId
                ]);

                $audit = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, created_at) VALUES (:uid, 'pruebas_ticket', :det, NOW())");
                $audit->execute([':uid' => $userId, ':det' => "Pruebas " . ($passed ? 'exitosas' : 'fallidas') . " para ticket #$ticketId"]);

                $_SESSION['success_message'] = 'Pruebas registradas. El ticket cambió de estado.';
                header('Location: my_assigned_tickets.php');
                exit;

            } catch (PDOException $e) {
                $message = 'Error al guardar pruebas: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
    
    // --- PROCESAR CIERRE Y SOLUCIÓN ---
    if ($_POST['action'] === 'cerrar_ticket') {
        $solucion = trim($_POST['solucion'] ?? '');

        if (strlen($solucion) < 10) {
            $message = 'La solución debe tener al menos 10 caracteres.';
            $messageType = 'danger';
        } else {
            try {
                // Guardar la solución y calcular el tiempo total de solución
                $stmt = $pdo->prepare("
                    UPDATE tickets 
                    SET solucion = :solucion, 
                        status = 'listo_para_entrega', 
                        estado_actual = 'Listo para Entrega',
                        fecha_cierre = NOW(),
                        tiempo_solucion = EXTRACT(EPOCH FROM (NOW() - created_at)) / 60,
                        updated_at = NOW() 
                    WHERE id = :id
                ");
                $stmt->execute([':solucion' => $solucion, ':id' => $ticketId]);

                // Auditoría
                $audit = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, created_at) VALUES (:uid, 'solucion_ticket', :det, NOW())");
                $audit->execute([':uid' => $userId, ':det' => "Solución registrada para ticket #$ticketId"]);

                $_SESSION['success_message'] = 'Solución guardada. El ticket está Listo para Entrega y puede generarse el Acta.';
                header('Location: ../../my_assigned_tickets.php');
                exit;

            } catch (PDOException $e) {
                $message = 'Error al guardar la solución: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

// 5. Cargar vista
require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-stethoscope mr-2 text-info"></i> Gestión de Ticket #<?php echo htmlspecialchars((string)($ticket['numero_ticket'] ?? $ticket['id'])); ?>
        </h1>
        <a href="my_assigned_tickets.php" class="btn btn-sm btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver a Mis Asignados
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Diagnóstico Técnico</h6>
                </div>
                <div class="card-body">
                    
                    <div class="alert alert-info">
                        <strong><i class="fas fa-exclamation-circle"></i> Problema reportado por el usuario:</strong><br>
                        <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                    </div>

                    <?php if ($ticket['status'] === 'en_diagnostico'): ?>
                    <!-- FORMULARIO DE DIAGNÓSTICO -->
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="save_diagnostico">

                        <!-- Datos del Equipo -->
                        <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-laptop"></i> Datos del Equipo</h5>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="serial">Serial / Código</label>
                                <input type="text" class="form-control" id="serial" name="serial" placeholder="Ej: CNM-2020-12345">
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="modelo">Modelo</label>
                                <input type="text" class="form-control" id="modelo" name="modelo" placeholder="Ej: Canaima Educativo 2.0">
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="tipo_equipo">Tipo de Equipo</label>
                                <select class="form-control" id="tipo_equipo" name="tipo_equipo">
                                    <option value="Canaima">Canaima</option>
                                    <option value="Escritorio">Escritorio</option>
                                    <option value="Laptop">Laptop</option>
                                    <option value="Impresora">Impresora</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>

                        <!-- Diagnóstico -->
                        <h5 class="text-primary border-bottom pb-2 mb-3 mt-3"><i class="fas fa-tools"></i> Diagnóstico</h5>
                        <div class="form-group">
                            <label for="diagnostico">Descripción de fallas y diagnóstico <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="diagnostico" name="diagnostico" rows="5" 
                                      placeholder="Describa las fallas encontradas, componentes afectados, etc." required minlength="10"></textarea>
                        </div>

                        <button type="submit" class="btn btn-info btn-lg btn-block mt-4">
                            <i class="fas fa-save mr-2"></i> Guardar Diagnóstico y Pasar a Pruebas
                        </button>
                    </form>

                    <?php elseif ($ticket['status'] === 'en_pruebas'): ?>
                    <!-- NUEVO FORMULARIO DE PRUEBAS -->
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="save_pruebas">

                        <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-flask"></i> Pruebas de Funcionamiento</h5>
                        <div class="form-group">
                            <label for="resultado_prueba">Resultados de las pruebas <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="resultado_prueba" name="resultado_prueba" rows="4" placeholder="Ej: Se encendió correctamente, teclado y pantalla funcionan..." required minlength="5"></textarea>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <button type="submit" name="passed" value="0" class="btn btn-danger btn-lg btn-block" onclick="return confirm('¿Las pruebas fallaron? El ticket volverá a diagnóstico.');">
                                    <i class="fas fa-times-circle mr-2"></i> Pruebas Fallidas
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" name="passed" value="1" class="btn btn-success btn-lg btn-block">
                                    <i class="fas fa-check-circle mr-2"></i> Pruebas Exitosas (OK)
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <?php elseif ($ticket['status'] === 'listo_para_entrega'): ?>
                    
                    <!-- FORMULARIO PARA CERRAR Y ESCRIBIR LA SOLUCIÓN -->
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="cerrar_ticket">

                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Las pruebas fueron exitosas. Para finalizar, describe la solución aplicada.
                        </div>

                        <h5 class="text-primary border-bottom pb-2 mb-3"><i class="fas fa-wrench"></i> Solución Aplicada</h5>
                        <div class="form-group">
                            <label for="solucion">Descripción de la solución <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="solucion" name="solucion" rows="5" 
                                      placeholder="Ej: Se cambió la memoria RAM, se formateó el equipo..." required minlength="10"></textarea>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg btn-block mt-4">
                            <i class="fas fa-save mr-2"></i> Guardar Solución y Pasar a Entrega
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Datos del Ticket</h6>
                </div>
                <div class="card-body">
                    <p><strong>Asunto:</strong><br><?php echo htmlspecialchars($ticket['subject']); ?></p>
                    <p><strong>Prioridad:</strong><br>
                        <?php
                        $badgeClass = ['baja' => 'badge-success', 'media' => 'badge-warning', 'alta' => 'badge-danger', 'critica' => 'badge-dark'];
                        ?>
                        <span class="badge <?php echo $badgeClass[$ticket['priority']] ?? 'badge-secondary'; ?>">
                            <?php echo ucfirst($ticket['priority']); ?>
                        </span>
                    </p>
                    <p><strong>Estado Actual:</strong><br>
                        <?php
                        // Asignamos el color y el texto según el estado real del ticket
                        $estadoActual = $ticket['status'];
                        $badgeEstado = 'badge-secondary'; // Color por defecto
                        $textoEstado = ucfirst(str_replace('_', ' ', $estadoActual));

                        if ($estadoActual === 'abierto') {
                            $badgeEstado = 'badge-primary';
                        } elseif ($estadoActual === 'en_diagnostico') {
                            $badgeEstado = 'badge-info';
                        } elseif ($estadoActual === 'en_pruebas') {
                            $badgeEstado = 'badge-warning';
                        } elseif ($estadoActual === 'listo_para_entrega') {
                            $badgeEstado = 'badge-success';
                        } elseif ($estadoActual === 'cerrado') {
                            $badgeEstado = 'badge-dark';
                        }
                        ?>
                        <span class="badge <?php echo $badgeEstado; ?>">
                            <?php echo $textoEstado; ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/../../vistas/parte_inferior.php';
require_once __DIR__ . '/../../session_watch.php';
?>