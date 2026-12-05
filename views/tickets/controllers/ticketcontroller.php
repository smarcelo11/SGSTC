<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Ticket.php';

class TicketController {
    private $ticketModel;
    private $userId;
    
    public function __construct(PDO $pdo, int $userId) {
        $this->ticketModel = new Ticket($pdo);
        $this->userId = $userId;
    }
    
    /**
     * Mostrar formulario de creación
     */
    public function showCreateForm(): void {
        // Verificar permisos (solo empleados pueden crear)
        if ($_SESSION['role'] !== 'empleado') {
            header('Location: dashboard.php?error=sin_permiso');
            exit;
        }
        
        require_once __DIR__ . '/../views/tickets/create.php';
    }
    
    /**
     * Procesar creación de ticket
     */
    public function create(): void {
        try {
            // Verificar CSRF
            $this->validateCSRF();
            
            // Verificar permisos
            if ($_SESSION['role'] !== 'empleado') {
                throw new Exception('No tienes permiso para crear tickets');
            }
            
            // Preparar datos
            $data = [
                'user_id' => $this->userId,
                'subject' => trim($_POST['subject'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'priority' => $_POST['priority'] ?? 'media'
            ];
            
            // Crear ticket
            $ticketId = $this->ticketModel->create($data);
            
            // Redireccionar con éxito
            $_SESSION['success_message'] = 'Ticket creado exitosamente #' . $ticketId;
            header('Location: my_tickets.php');
            exit;
            
        } catch (InvalidArgumentException $e) {
            $_SESSION['error_message'] = $e->getMessage();
            header('Location: create_ticket.php');
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Error al crear el ticket: ' . $e->getMessage();
            header('Location: create_ticket.php');
            exit;
        }
    }
    
    /**
     * Validar token CSRF
     */
    private function validateCSRF(): void {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            throw new Exception('Token CSRF inválido');
        }
    }
}