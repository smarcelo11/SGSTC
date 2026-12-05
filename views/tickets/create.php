<?php
// Verificar que el usuario esté autenticado y sea empleado
if (!isset($_SESSION['user_authenticated']) || $_SESSION['role'] !== 'empleado') {
    header('Location: ../../login.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear Ticket - SGSTC</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
</head>
<body>
    <div id="wrapper">
        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="my_tickets.php">
                    <i class="fas fa-fw fa-ticket-alt"></i>
                    <span>Mis Tickets</span>
                </a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="create_ticket.php">
                    <i class="fas fa-fw fa-plus-circle"></i>
                    <span>Nuevo Ticket</span>
                </a>
            </li>
        </ul>

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>
                    <h5 class="m-0 font-weight-bold text-primary">Sistema de Gestión de Soporte Técnico Canaima</h5>
                    
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item">
                            <span class="mr-3 d-none d-lg-inline text-gray-600 small">
                                <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                Salir
                            </a>
                        </li>
                    </ul>
                </nav>

                <!-- Main Content -->
                <div class="container-fluid">
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Nuevo Ticket de Soporte</h1>
                    </div>

                    <!-- Mensajes de error/éxito -->
                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php 
                            echo htmlspecialchars($_SESSION['error_message']);
                            unset($_SESSION['error_message']);
                            ?>
                            <button type="button" class="close" data-dismiss="alert">
                                <span>&times;</span>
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
                                    <form method="POST" action="create_ticket.php" id="ticketForm">
                                        <!-- CSRF Token -->
                                        <input type="hidden" name="csrf_token" 
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="action" value="create">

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
                                            <small class="form-text text-muted">
                                                Mínimo 5 caracteres, máximo 150
                                            </small>
                                        </div>

                                        <div class="form-group">
                                            <label for="priority">Prioridad <span class="text-danger">*</span></label>
                                            <select class="form-control" id="priority" name="priority" required>
                                                <option value="baja">Baja</option>
                                                <option value="media" selected>Media</option>
                                                <option value="alta">Alta</option>
                                                <option value="critica">Crítica</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label for="description">Descripción <span class="text-danger">*</span></label>
                                            <textarea class="form-control" 
                                                      id="description" 
                                                      name="description" 
                                                      rows="6" 
                                                      placeholder="Describa detalladamente el problema que presenta el equipo"
                                                      required 
                                                      minlength="10"></textarea>
                                            <small class="form-text text-muted">
                                                Mínimo 10 caracteres. Sea lo más específico posible.
                                            </small>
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

                        <!-- Sidebar de ayuda -->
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
            </div>
        </div>
    </div>

    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/sb-admin-2.min.js"></script>
    <script>
        // Validación adicional en cliente
        $(document).ready(function() {
            $('#ticketForm').on('submit', function(e) {
                var subject = $('#subject').val().trim();
                var description = $('#description').val().trim();
                var confirmChecked = $('#confirmCheck').is(':checked');
                
                if (subject.length < 5) {
                    e.preventDefault();
                    alert('El asunto debe tener al menos 5 caracteres');
                    return false;
                }
                
                if (description.length < 10) {
                    e.preventDefault();
                    alert('La descripción debe tener al menos 10 caracteres');
                    return false;
                }
                
                if (!confirmChecked) {
                    e.preventDefault();
                    alert('Debe confirmar que la información es correcta');
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>