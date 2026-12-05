<?php
declare(strict_types=1);

// ============================================
// 1. PRIMERO: Configuración de sesión y seguridad
// ============================================
require_once __DIR__ . '/../../llave.php';   // Configuración de sesión
require_once __DIR__ . '/../../session_watch.php';
//require_once __DIR__ . '/../../token.php';   // Tokens CSRF

//// ============================================
//// 2. SEGUNDO: Verificar autenticación
//// ============================================
//if (!isset($_SESSION['user_authenticated']) || $_SESSION['user_authenticated'] !== true) {
//    header('Location: ../../login.php');
//    exit;
//}

//// Verificar rol (solo empleados)
//if ($_SESSION['role'] !== 'empleado') {
//    header('Location: ../../index.php?error=sin_permiso');
//    exit;
//}

// ============================================
// 3. TERCERO: Configuración general y base de datos
// ============================================
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/models/Ticket.php';

$ticketModel = new Ticket($pdo);

// ============================================
// 4. CUARTO: Procesar creación del ticket
// ============================================
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    // Validar CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Token CSRF inválido';
        $messageType = 'danger';
    } else {
        try {
            // Generar el número de ticket automáticamente (Ej: TKT-2026-00001)
            $prefijo = 'TKT-' . date('Y') . '-';
            // Nota: Esto debería hacerse en el modelo Ticket.php consultando el último ID,
            // pero para la vista lo preparamos aquí.
            
            $data = [
                'user_id'     => (int) $_SESSION['user_id'],
                'numero_ticket' => $_POST['numero_ticket'] ?? null, // Lo capturamos (o se genera en el modelo)
                'subject'     => trim($_POST['subject'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'priority'    => $_POST['priority'] ?? 'media',
                'status'      => 'abierto', // Forzamos el estado inicial
                'created_at'  => date('Y-m-d H:i:s'), // Fecha de creación actual
                // Los campos fecha_cierre, solucion, tiempos, se dejan en null por defecto en la BD
            ];
            
            // Llamamos al modelo (asegúrate de que Ticket.php acepte estos nuevos campos)
            $ticketId = $ticketModel->create($data);
            
            $_SESSION['success_message'] = 'Ticket #' . $ticketId . ' creado exitosamente';
            header('Location: my_tickets.php');
            exit;
            
        } catch (InvalidArgumentException $e) {
            $message = $e->getMessage();
            $messageType = 'danger';
        } catch (Exception $e) {
            $message = 'Error al crear el ticket: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

// ============================================
// 5. QUINTO: Incluir VISTAS
// ============================================
require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Nuevo Ticket de Soporte</h1>
        <a href="my_tickets.php" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver a Mis Tickets
        </a>
    </div>

    <!-- Mensajes de error -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Completar los datos del ticket</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="ticketForm">
                        <!-- CSRF Token generado por token.php -->
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="create">
                        <!-- Número de Ticket (Autogenerado) -->
                        <div class="row mb-4">
                            <!-- Número de Ticket -->
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label for="numero_ticket" class="small font-weight-bold">Número de Ticket</label>
                                    <input type="text" 
                                           class="form-control bg-light font-weight-bold text-primary" 
                                           id="numero_ticket" 
                                           name="numero_ticket" 
                                           value="<?php echo htmlspecialchars($numero_ticket ?? 'Autogenerado'); ?>" 
                                           readonly>
                                </div>
                            </div>

                            <!-- Fecha de Creación -->
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label for="fecha_creacion" class="small font-weight-bold">Fecha de Creación</label>
                                    <input type="text" 
                                           class="form-control bg-light text-muted" 
                                           id="fecha_creacion" 
                                           name="fecha_creacion" 
                                           value="<?php echo date('d/m/Y H:i'); ?>" 
                                           readonly>
                                </div>
                            </div>

                            <!-- Fecha de Actualización -->
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label for="fecha_actualizacion" class="small font-weight-bold">Última Actualización</label>
                                    <input type="text" 
                                           class="form-control bg-light text-muted" 
                                           id="fecha_actualizacion" 
                                           name="fecha_actualizacion" 
                                           value="Sin actualizaciones" 
                                           readonly>
                                </div>
                            </div>
                        </div>
                        <!-- Asunto -->
                        <div class="form-group">
                            <label for="subject">Asunto <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="subject" 
                                   name="subject" 
                                   placeholder="Breve descripción del problema" 
                                   required 
                                   minlength="5" 
                                   maxlength="150">
                            <small class="form-text text-muted">Mínimo 5 caracteres, máximo 150</small>
                        </div>
                        <!-- Prioridad -->
                        <div class="row mb-3">
                            <!-- Prioridad -->
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="priority">Prioridad <span class="text-danger">*</span></label>
                                    <select class="form-control" id="priority" name="priority" required>
                                        <option value="baja">Baja</option>
                                        <option value="media" selected>Media</option>
                                        <option value="alta">Alta</option>
                                        <option value="critica">Crítica</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Estado Actual (Solo lectura) -->
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label for="estado_actual">Estado Actual</label>
                                    <input type="text" 
                                           class="form-control bg-light font-weight-bold" 
                                           id="estado_actual" 
                                           name="estado_actual" 
                                           value="Abierto" 
                                           readonly>
                                </div>
                            </div>
                        </div>
                        <!-- descripcion -->
                        <div class="form-group">
                            <label for="description">Descripción <span class="text-danger">*</span></label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="6" 
                                      placeholder="Describa detalladamente el problema que presenta el equipo"
                                      required 
                                      minlength="10"></textarea>
                            <small class="form-text text-muted">Mínimo 10 caracteres. Sea lo más específico posible.</small>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="confirmCheck" required>
                                <label class="custom-control-label" for="confirmCheck">
                                    Confirmo que la información proporcionada es correcta
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg btn-block">
                            <i class="fas fa-paper-plane mr-2"></i>Crear Ticket
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Información</h6>
                </div>
                <div class="card-body">
                    <h5><i class="fas fa-info-circle text-primary mr-2"></i>Consejos</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success mr-2"></i>
                            <strong>Asunto claro:</strong> Sea conciso pero descriptivo
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success mr-2"></i>
                            <strong>Prioridad:</strong> Asigne la prioridad correcta
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-check-circle text-success mr-2"></i>
                            <strong>Descripción:</strong> Incluya detalles técnicos
                        </li>
                    </ul>
                    <hr>
                    <h5><i class="fas fa-clock text-warning mr-2"></i>Estado del Ticket</h5>
                    <p class="text-muted small">
                        Al crear el ticket, su estado será <span class="badge badge-primary">Abierto</span>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
// ============================================
// 6. SEXTO: Incluir parte inferior y monitoreo
// ============================================
require_once __DIR__ . '/../../vistas/parte_inferior.php';
?>