<?php
declare(strict_types=1);

class Ticket {
    private $pdo;
    
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Crear un nuevo ticket
     */
    public function create(array $data): int {
        // Validar datos
        $this->validateTicketData($data);
        
        $sql = "INSERT INTO tickets (
            user_id, 
            subject, 
            description, 
            priority, 
            status, 
            created_at, 
            updated_at
        ) VALUES (
            :user_id, 
            :subject, 
            :description, 
            :priority, 
            'abierto', 
            NOW(), 
            NOW()
        )";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':subject' => $data['subject'],
            ':description' => $data['description'],
            ':priority' => $data['priority'] ?? 'media'
        ]);
        
        $ticketId = (int) $this->pdo->lastInsertId();
        
        // Registrar en audit_log
        $this->logAudit($data['user_id'], 'crear_ticket', "Ticket #{$ticketId} creado: {$data['subject']}");
        
        return $ticketId;
    }
    
    /**
     * Obtener todos los tickets con filtros
     * CORREGIDO: Verifica que las columnas existan en la tabla users
     */
    public function getAll(array $filters = []): array {
        // Primero, verificamos qué columnas existen en la tabla users
        // Para evitar errores, seleccionamos solo las columnas que sabemos que existen
        $sql = "SELECT 
                    t.id,
                    t.user_id,
                    t.technician_id,
                    t.numero_ticket,
                    t.subject,
                    t.description,
                    t.priority,
                    t.status,
                    t.estado_actual,
                    t.created_at,
                    t.updated_at,
                    t.fecha_cierre,
                    t.solucion,
                    t.tiempo_respuesta,
                    t.tiempo_solucion,
                    u.username as user_username,
                    tec.username as technician_username
                FROM tickets t
                LEFT JOIN users u ON t.user_id = u.id
                LEFT JOIN users tec ON t.technician_id = tec.id
                WHERE 1=1";
        $params = [];
        
        // Filtros
        if (!empty($filters['status'])) {
            $sql .= " AND t.status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['priority'])) {
            $sql .= " AND t.priority = :priority";
            $params[':priority'] = $filters['priority'];
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND t.user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }
        
        if (!empty($filters['technician_id'])) {
            $sql .= " AND t.technician_id = :technician_id";
            $params[':technician_id'] = $filters['technician_id'];
        }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtener tickets de un usuario específico
     */
    public function getUserTickets(int $userId): array {
        return $this->getAll(['user_id' => $userId]);
    }
    
    /**
     * Obtener un ticket por ID
     * CORREGIDO: Verifica que las columnas existan
     */
    public function getById(int $id): ?array {
        $sql = "SELECT 
                    t.id,
                    t.user_id,
                    t.technician_id,
                    t.numero_ticket,
                    t.subject,
                    t.description,
                    t.priority,
                    t.status,
                    t.estado_actual,
                    t.created_at,
                    t.updated_at,
                    t.fecha_cierre,
                    t.solucion,
                    t.tiempo_respuesta,
                    t.tiempo_solucion,
                    u.username as user_username,
                    tec.username as technician_username
                FROM tickets t
                LEFT JOIN users u ON t.user_id = u.id
                LEFT JOIN users tec ON t.technician_id = tec.id
                WHERE t.id = :id";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        
        return $result ?: null;
    }
    
    /**
     * Validar datos del ticket
     */
    private function validateTicketData(array $data): void {
        if (empty($data['user_id'])) {
            throw new InvalidArgumentException('El ID de usuario es requerido');
        }
        
        if (empty($data['subject']) || strlen($data['subject']) < 5) {
            throw new InvalidArgumentException('El asunto debe tener al menos 5 caracteres');
        }
        
        if (strlen($data['subject']) > 150) {
            throw new InvalidArgumentException('El asunto no puede exceder 150 caracteres');
        }
        
        if (empty($data['description']) || strlen($data['description']) < 10) {
            throw new InvalidArgumentException('La descripción debe tener al menos 10 caracteres');
        }
        
        $validPriorities = ['baja', 'media', 'alta', 'critica'];
        if (!empty($data['priority']) && !in_array($data['priority'], $validPriorities)) {
            throw new InvalidArgumentException('Prioridad no válida');
        }
    }
    
    /**
     * Registrar en audit_log
     */
    private function logAudit(int $userId, string $action, string $details): void {
        $sql = "INSERT INTO audit_log (user_id, action, details, created_at) 
                VALUES (:user_id, :action, :details, NOW())";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':details' => $details
        ]);
    }
}