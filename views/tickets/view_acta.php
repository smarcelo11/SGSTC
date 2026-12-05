<?php
// view_acta.php - Vista del Acta de Entrega
declare(strict_types=1);

require_once __DIR__ . '/../../llave.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

$ticketId = (int) ($_GET['id'] ?? 0);
if ($ticketId <= 0) {
    header('Location: ../../index.php?error=ID no válido');
    exit;
}

try {
    // Obtener datos del acta, del ticket y del técnico
    $stmt = $pdo->prepare("
        SELECT 
            a.id as acta_id, a.created_at as acta_fecha, a.signed,
            t.numero_ticket, t.subject, t.description, t.solucion, t.fecha_cierre,
            u.username as user_username, u.full_name as user_name, u.cedula as user_cedula,
            tec.username as tech_username, tec.full_name as tech_name, tec.cedula as tech_cedula,
            d.equipo_serial, d.equipo_modelo
        FROM actas_entrega a
        JOIN tickets t ON a.ticket_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
        LEFT JOIN users tec ON a.generated_by = tec.id
        LEFT JOIN diagnosticos d ON t.id = d.ticket_id
        WHERE a.ticket_id = :id
        ORDER BY d.id ASC
        LIMIT 1
    ");
    $stmt->execute([':id' => $ticketId]);
    $acta = $stmt->fetch();

    if (!$acta) {
        header('Location: ../../index.php?error=Acta no encontrada para este ticket');
        exit;
    }
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

$nombreArchivo = 'SGSTC_ACTA_' . ($acta['numero_ticket'] ?? $acta['ticket_id']);

require_once __DIR__ . '/../../vistas/parte_superior.php';
?>

<style>
    @media print {
        #accordionSidebar, .topbar, .footer, .scroll-to-top, .btn, .d-sm-flex, .navbar {
            display: none !important;
        }
        body {
            background-color: white !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
        }
        .card-body {
            padding: 0 !important;
        }
        .container-fluid {
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
    }
</style>

<div class="container-fluid">
    <head><link href="<?php echo $basePath; ?>css/custom.css" rel="stylesheet"></head>
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-file-signature mr-2 text-primary"></i> Acta de Entrega
        </h1>
        <div>
            <button onclick="window.print()" class="btn btn-sm btn-info shadow-sm mr-2">
                <i class="fas fa-print"></i> Imprimir / Guardar PDF
            </button>
            <a href="my_assigned_tickets.php" class="btn btn-sm btn-secondary shadow-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <!-- Documento del Acta -->
    <div class="card shadow mb-4">
        <?php if ($acta['signed'] == 1): ?>
        <style>
            .watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) rotate(-45deg);
                font-size: 15rem;
                color: rgba(28, 200, 138, 0.1); /* Color verde muy transparente */
                font-weight: bold;
                z-index: 0;
                pointer-events: none;
                text-transform: uppercase;
                white-space: nowrap;
            }
            /* Asegurar que el contenido esté por encima del sello */
            .card-body { position: relative; z-index: 1; background: transparent; }
        </style>
        <div class="watermark">FIRMADA</div>
        <?php endif; ?>
        <div class="card-body p-5">
            
            <!-- Encabezado -->
            <div class="text-center mb-4">
                <img src="../../canaima.png" alt="Logo Canaima" style="max-width: 150px; height: auto;" class="mb-3">
                <h3 class="font-weight-bold text-uppercase">Acta de Entrega de Equipo</h3>
                <p class="text-muted mb-1">Dirección General de Tecnología de la Información y Comunicación (DGTIC)</p>
                <p class="text-muted small">Ministerio de Tecnologia, Altamira - Caracas</p>
                <hr>
            </div>

            <!-- Datos Generales -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Número de Ticket:</strong> <?php echo htmlspecialchars((string)($acta['numero_ticket'] ?? '#' . $acta['acta_id'])); ?></p>
                    <p class="mb-1"><strong>Fecha de Emisión:</strong> <?php echo date('d/m/Y H:i', strtotime($acta['acta_fecha'] ?? 'now')); ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Fecha de Cierre:</strong> <?php echo !empty($acta['fecha_cierre']) ? date('d/m/Y H:i', strtotime($acta['fecha_cierre'])) : 'N/A'; ?></p>
                    <p class="mb-1"><strong>Estado del Acta:</strong> 
                        <?php echo $acta['signed'] == 1 ? '<span class="text-success">Firmada</span>' : '<span class="text-warning">Pendiente por Firma</span>'; ?>
                    </p>
                </div>
            </div>

            <!-- Datos del Equipo -->
            <h5 class="font-weight-bold mt-4 mb-2 border-bottom pb-1">1. Datos del Equipo</h5>
            <table class="table table-sm table-bordered">
                <tr>
                    <th style="width: 20%;">Serial / Código:</th>
                    <td style="width: 30%;"><?php echo htmlspecialchars((string)($acta['equipo_serial'] ?? 'No registrado')); ?></td>
                    <th style="width: 20%;">Modelo:</th>
                    <td style="width: 30%;"><?php echo htmlspecialchars((string)($acta['equipo_modelo'] ?? 'No registrado')); ?></td>
                </tr>
            </table>

            <!-- Datos del Usuario y Técnico -->
            <h5 class="font-weight-bold mt-4 mb-2 border-bottom pb-1">2. Datos de las Partes</h5>
            <table class="table table-sm table-bordered">
                <tr>
                    <th style="width: 25%;">Recibido por (Usuario):</th>
                    <td style="width: 25%;"><?php echo htmlspecialchars((string)($acta['user_name'] ?? $acta['user_username'] ?? 'N/A')); ?></td>
                    <th style="width: 25%;">Cédula del Usuario:</th>
                    <td style="width: 25%;"><?php echo htmlspecialchars((string)($acta['user_cedula'] ?? 'No registrada')); ?></td>
                </tr>
                <tr>
                    <th>Entregado por (Técnico):</th>
                    <td><?php echo htmlspecialchars((string)($acta['tech_name'] ?? $acta['tech_username'] ?? 'N/A')); ?></td>
                    <th>Cédula del Técnico:</th>
                    <td><?php echo htmlspecialchars((string)($acta['tech_cedula'] ?? 'No registrada')); ?></td>
                </tr>
            </table>

            <!-- Detalles del Soporte -->
            <h5 class="font-weight-bold mt-4 mb-2 border-bottom pb-1">3. Detalles del Soporte</h5>
            <table class="table table-sm table-bordered">
                <tr>
                    <th style="width: 25%;">Motivo del Soporte:</th>
                    <td><?php echo nl2br(htmlspecialchars((string)($acta['subject'] ?? 'No registrado'))); ?></td>
                </tr>
                <tr>
                    <th>Solución Aplicada:</th>
                    <td><?php echo nl2br(htmlspecialchars((string)($acta['solucion'] ?? 'No registrada'))); ?></td>
                </tr>
            </table>

            <!-- Conformidad -->
            <div class="alert alert-light border mt-4">
                <p class="small mb-0 text-justify">
                    <strong>Declaración de Conformidad:</strong> Yo, <strong><?php echo htmlspecialchars((string)($acta['user_name'] ?? $acta['user_username'] ?? 'el usuario')); ?></strong>, 
                    certifico que he recibido el equipo mencionado en este documento en óptimas condiciones de funcionamiento, 
                    habiendo sido reparado y verificado por el personal técnico de la DGTIC. 
                    Doy fe de que la solución descrita anteriormente solventó la falla reportada.
                </p>
            </div>

            <!-- Firmas -->
            <div class="row mt-5 pt-4">
                <div class="col-md-6 text-center">
                    <div style="border-top: 1px solid #000; width: 80%; margin: 0 auto;"></div>
                    <p class="mt-2 mb-0"><strong>Técnico Responsable</strong></p>
                    <p class="small text-muted"><?php echo htmlspecialchars((string)($acta['tech_name'] ?? $acta['tech_username'] ?? 'N/A')); ?></p>
                </div>
                <div class="col-md-6 text-center">
                    <div style="border-top: 1px solid #000; width: 80%; margin: 0 auto;"></div>
                    <p class="mt-2 mb-0"><strong>Recibido por (Usuario)</strong></p>
                    
                    <?php if ($acta['signed'] == 1): ?>
                        <!-- Si está firmada, muestra el sello de validación -->
                        <p class="small text-success mb-0">
                            <i class="fas fa-check-circle"></i> <strong>Firmado Digitalmente</strong><br>
                            <?php echo htmlspecialchars((string)($acta['user_name'] ?? $acta['user_username'] ?? 'N/A')); ?><br>
                            C.I. <?php echo htmlspecialchars((string)($acta['user_cedula'] ?? 'N/A')); ?><br>
                            <span class="text-muted" style="font-size: 0.7rem;">
                                Fecha: <?php echo date('d/m/Y H:i'); ?>
                            </span>
                        </p>
                    <?php else: ?>
                        <!-- Si no está firmada, deja el espacio normal -->
                        <p class="small text-muted"><?php echo htmlspecialchars((string)($acta['user_name'] ?? $acta['user_username'] ?? 'N/A')); ?></p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // Cambia el título de la página para que al guardar el PDF salga el número de ticket
    document.title = "<?php echo $nombreArchivo; ?>";
</script>

<?php 
require_once __DIR__ . '/../../vistas/parte_inferior.php';
require_once __DIR__ . '/../../session_watch.php';
?>