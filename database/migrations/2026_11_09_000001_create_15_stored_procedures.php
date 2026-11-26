<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $procedures = [
        'sp_registrar_usuario', 'sp_login_usuario', 'sp_verificar_codigo_gmail',
        'sp_cambiar_contrasena', 'sp_cambiar_rol_usuario', 'sp_listar_eventos',
        'sp_detalle_evento', 'sp_crear_evento', 'sp_editar_evento',
        'sp_eliminar_evento_sin_ventas', 'sp_registrar_ticket',
        'sp_listar_mis_tickets', 'sp_validar_ticket',
        'sp_listar_eventos_organizador', 'sp_reporte_ventas_organizador',
    ];

    public function up(): void
    {
        foreach ($this->procedures as $procedure) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$procedure}");
        }

        $sql = [];
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_registrar_usuario(
    IN p_name VARCHAR(100), IN p_email VARCHAR(190), IN p_password_hash VARCHAR(255), IN p_phone VARCHAR(30)
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN RESIGNAL; END;
    IF EXISTS (SELECT 1 FROM users WHERE email = LOWER(TRIM(p_email))) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El correo ya está registrado';
    END IF;
    INSERT INTO users (name,email,password,phone,role,created_at,updated_at)
    VALUES (p_name,LOWER(TRIM(p_email)),p_password_hash,p_phone,'customer',NOW(),NOW());
    SELECT LAST_INSERT_ID() AS user_id;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_login_usuario(IN p_email VARCHAR(190))
BEGIN
    SELECT id,name,email,password,phone,role,email_verified_at,
           email_verification_code_hash,email_verification_expires_at,email_verification_last_sent_at
    FROM users WHERE email = LOWER(TRIM(p_email)) LIMIT 1;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_verificar_codigo_gmail(IN p_email VARCHAR(190))
BEGIN
    DECLARE v_id BIGINT UNSIGNED DEFAULT NULL;
    SELECT id INTO v_id FROM users
    WHERE email = LOWER(TRIM(p_email)) AND email_verified_at IS NULL
      AND email_verification_code_hash IS NOT NULL
      AND email_verification_expires_at IS NOT NULL
      AND email_verification_expires_at >= NOW()
    LIMIT 1;
    IF v_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Código inexistente o vencido'; END IF;
    UPDATE users SET email_verified_at=NOW(), email_verification_code_hash=NULL,
        email_verification_expires_at=NULL,email_verification_last_sent_at=NULL,updated_at=NOW()
    WHERE id=v_id;
    SELECT v_id AS user_id;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_cambiar_contrasena(IN p_user_id BIGINT UNSIGNED, IN p_password_hash VARCHAR(255))
BEGIN
    IF p_password_hash IS NULL OR CHAR_LENGTH(p_password_hash) < 20 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hash de contraseña no válido';
    END IF;
    UPDATE users SET password=p_password_hash,updated_at=NOW() WHERE id=p_user_id;
    IF ROW_COUNT() = 0 AND NOT EXISTS (SELECT 1 FROM users WHERE id=p_user_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Usuario no encontrado';
    END IF;
    SELECT p_user_id AS user_id;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_cambiar_rol_usuario(
    IN p_actor_id BIGINT UNSIGNED, IN p_user_id BIGINT UNSIGNED, IN p_role VARCHAR(20)
)
BEGIN
    DECLARE v_actor_role VARCHAR(20) DEFAULT NULL;
    DECLARE v_target_role VARCHAR(20) DEFAULT NULL;
    DECLARE v_admins INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN RESIGNAL; END;
    SELECT role INTO v_actor_role FROM users WHERE id=p_actor_id LIMIT 1;
    SELECT role INTO v_target_role FROM users WHERE id=p_user_id LIMIT 1;
    IF v_actor_role <> 'admin' OR v_actor_role IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No autorizado'; END IF;
    IF v_target_role IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Usuario no encontrado'; END IF;
    IF p_role NOT IN ('admin','organizer','customer','staff') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rol no válido'; END IF;
    SELECT COUNT(*) INTO v_admins FROM users WHERE role='admin';
    IF v_target_role='admin' AND p_role<>'admin' AND v_admins<=1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No se puede quitar el último administrador';
    END IF;
    UPDATE users SET role=p_role,updated_at=NOW() WHERE id=p_user_id;
    SELECT p_user_id AS user_id,p_role AS role;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_listar_eventos(IN p_search VARCHAR(190), IN p_city VARCHAR(80), IN p_status VARCHAR(20))
BEGIN
    SELECT e.*,u.name AS organizer_name,
           COALESCE((SELECT SUM(tt.capacity-tt.sold) FROM ticket_types tt WHERE tt.event_id=e.id),0) AS available_tickets
    FROM events e JOIN users u ON u.id=e.organizer_id
    WHERE (p_status IS NULL OR e.status=p_status)
      AND (p_search IS NULL OR e.title LIKE CONCAT('%',p_search,'%') OR e.category LIKE CONCAT('%',p_search,'%') OR e.city LIKE CONCAT('%',p_search,'%'))
      AND (p_city IS NULL OR e.city=p_city)
    ORDER BY e.start_at ASC;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_detalle_evento(IN p_event_id BIGINT UNSIGNED)
BEGIN
    SELECT e.*,u.name AS organizer_name,tt.id AS ticket_type_id,tt.name AS ticket_type_name,tt.description AS ticket_type_description,tt.price,tt.capacity,tt.sold,GREATEST(tt.capacity-tt.sold,0) AS available
    FROM events e JOIN users u ON u.id=e.organizer_id LEFT JOIN ticket_types tt ON tt.event_id=e.id
    WHERE e.id=p_event_id ORDER BY tt.price ASC;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_crear_evento(
    IN p_organizer_id BIGINT UNSIGNED, IN p_title VARCHAR(160), IN p_slug VARCHAR(190),
    IN p_description TEXT, IN p_category VARCHAR(80), IN p_venue VARCHAR(160), IN p_city VARCHAR(80),
    IN p_address VARCHAR(200), IN p_start_at DATETIME, IN p_end_at DATETIME, IN p_image VARCHAR(255),
    IN p_status VARCHAR(20), IN p_featured TINYINT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM users WHERE id=p_organizer_id AND role IN ('organizer','admin')) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Organizador no válido';
    END IF;
    IF p_status NOT IN ('draft','published','cancelled','finished') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Estado no válido'; END IF;
    INSERT INTO events (organizer_id,title,slug,description,category,venue,city,address,start_at,end_at,image,status,featured,created_at,updated_at)
    VALUES (p_organizer_id,p_title,p_slug,p_description,p_category,p_venue,p_city,p_address,p_start_at,p_end_at,p_image,p_status,p_featured,NOW(),NOW());
    SELECT LAST_INSERT_ID() AS event_id;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_editar_evento(
    IN p_event_id BIGINT UNSIGNED, IN p_actor_id BIGINT UNSIGNED, IN p_title VARCHAR(160),
    IN p_description TEXT, IN p_category VARCHAR(80), IN p_venue VARCHAR(160), IN p_city VARCHAR(80),
    IN p_address VARCHAR(200), IN p_start_at DATETIME, IN p_end_at DATETIME, IN p_image VARCHAR(255),
    IN p_status VARCHAR(20), IN p_featured TINYINT
)
BEGIN
    DECLARE v_owner BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_role VARCHAR(20) DEFAULT NULL;
    SELECT organizer_id INTO v_owner FROM events WHERE id=p_event_id LIMIT 1;
    SELECT role INTO v_role FROM users WHERE id=p_actor_id LIMIT 1;
    IF v_owner IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Evento no encontrado'; END IF;
    IF v_owner<>p_actor_id AND (v_role IS NULL OR v_role<>'admin') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No autorizado'; END IF;
    UPDATE events SET title=p_title,description=p_description,category=p_category,venue=p_venue,city=p_city,
      address=p_address,start_at=p_start_at,end_at=p_end_at,image=COALESCE(p_image,image),status=p_status,
      featured=p_featured,updated_at=NOW() WHERE id=p_event_id;
    SELECT p_event_id AS event_id;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_eliminar_evento_sin_ventas(IN p_event_id BIGINT UNSIGNED, IN p_actor_id BIGINT UNSIGNED)
BEGIN
    DECLARE v_owner BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_role VARCHAR(20) DEFAULT NULL;
    DECLARE v_sales INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
    START TRANSACTION;
    SELECT organizer_id INTO v_owner FROM events WHERE id=p_event_id FOR UPDATE;
    SELECT role INTO v_role FROM users WHERE id=p_actor_id;
    IF v_owner IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Evento no encontrado'; END IF;
    IF v_owner<>p_actor_id AND (v_role IS NULL OR v_role<>'admin') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No autorizado'; END IF;
    SELECT COUNT(*) INTO v_sales FROM order_items oi JOIN ticket_types tt ON tt.id=oi.ticket_type_id WHERE tt.event_id=p_event_id;
    IF v_sales>0 OR EXISTS(SELECT 1 FROM tickets t JOIN ticket_types tt ON tt.id=t.ticket_type_id WHERE tt.event_id=p_event_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El evento tiene ventas o tickets y no puede eliminarse';
    END IF;
    DELETE FROM ticket_types WHERE event_id=p_event_id;
    DELETE FROM events WHERE id=p_event_id;
    COMMIT;
    SELECT p_event_id AS deleted_event_id;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_registrar_ticket(
    IN p_user_id BIGINT UNSIGNED, IN p_ticket_type_id BIGINT UNSIGNED, IN p_quantity INT,
    IN p_holder_name VARCHAR(120), IN p_order_code VARCHAR(255)
)
BEGIN
    DECLARE v_event_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_price DECIMAL(10,2) DEFAULT 0;
    DECLARE v_capacity INT DEFAULT 0;
    DECLARE v_sold INT DEFAULT 0;
    DECLARE v_order_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_i INT DEFAULT 0;
    DECLARE v_total DECIMAL(10,2) DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
    IF p_quantity IS NULL OR p_quantity<1 OR p_quantity>10 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cantidad no válida'; END IF;
    START TRANSACTION;
    SELECT event_id,price,capacity,sold INTO v_event_id,v_price,v_capacity,v_sold
      FROM ticket_types WHERE id=p_ticket_type_id FOR UPDATE;
    IF v_event_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Tipo de entrada no encontrado'; END IF;
    IF NOT EXISTS(SELECT 1 FROM events WHERE id=v_event_id AND status='published') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El evento no está disponible'; END IF;
    IF (v_capacity-v_sold)<p_quantity OR v_capacity<=v_sold THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stock insuficiente: no hay entradas disponibles'; END IF;
    IF NOT EXISTS(SELECT 1 FROM users WHERE id=p_user_id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cliente no encontrado'; END IF;
    SET v_total=v_price*p_quantity;
    INSERT INTO orders(user_id,code,total,status,payment_method,created_at,updated_at)
      VALUES(p_user_id,p_order_code,v_total,'paid','demo',NOW(),NOW());
    SET v_order_id=LAST_INSERT_ID();
    INSERT INTO order_items(order_id,ticket_type_id,quantity,unit_price,subtotal,created_at,updated_at)
      VALUES(v_order_id,p_ticket_type_id,p_quantity,v_price,v_total,NOW(),NOW());
    UPDATE ticket_types SET sold=sold+p_quantity,updated_at=NOW() WHERE id=p_ticket_type_id AND capacity-sold>=p_quantity;
    IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No se pudo reservar el stock'; END IF;
    WHILE v_i<p_quantity DO
      INSERT INTO tickets(order_id,ticket_type_id,code,holder_name,status,created_at,updated_at)
      VALUES(v_order_id,p_ticket_type_id,CONCAT('ENT-',UPPER(REPLACE(UUID(),'-',''))),p_holder_name,'valid',NOW(),NOW());
      SET v_i=v_i+1;
    END WHILE;
    COMMIT;
    SELECT v_order_id AS order_id,v_total AS total;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_listar_mis_tickets(IN p_user_id BIGINT UNSIGNED)
BEGIN
    SELECT t.*,o.code AS order_code,tt.name AS ticket_type_name,tt.price,e.id AS event_id,e.title AS event_title,e.start_at,e.venue,e.city
    FROM tickets t JOIN orders o ON o.id=t.order_id JOIN ticket_types tt ON tt.id=t.ticket_type_id
    JOIN events e ON e.id=tt.event_id WHERE o.user_id=p_user_id ORDER BY t.created_at DESC;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_validar_ticket(IN p_code VARCHAR(50), IN p_actor_id BIGINT UNSIGNED)
BEGIN
    DECLARE v_ticket_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_owner BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_role VARCHAR(20) DEFAULT NULL;
    DECLARE v_holder VARCHAR(120) DEFAULT NULL;
    DECLARE v_title VARCHAR(160) DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
    START TRANSACTION;
    SELECT t.id,t.status,e.organizer_id,t.holder_name,e.title
      INTO v_ticket_id,v_status,v_owner,v_holder,v_title
      FROM tickets t JOIN ticket_types tt ON tt.id=t.ticket_type_id JOIN events e ON e.id=tt.event_id
      WHERE t.code=UPPER(TRIM(p_code)) LIMIT 1 FOR UPDATE;
    SELECT role INTO v_role FROM users WHERE id=p_actor_id;
    IF v_ticket_id IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ticket inexistente'; END IF;
    IF v_role IS NULL OR (v_role NOT IN ('admin','staff') AND NOT (v_role='organizer' AND v_owner=p_actor_id)) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No autorizado para validar este ticket';
    END IF;
    IF v_status<>'valid' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El ticket ya fue usado o está cancelado'; END IF;
    UPDATE tickets SET status='used',used_at=NOW(),updated_at=NOW() WHERE id=v_ticket_id AND status='valid';
    IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El ticket ya fue validado'; END IF;
    COMMIT;
    SELECT v_ticket_id AS ticket_id,v_holder AS holder_name,v_title AS event_title,'used' AS status;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_listar_eventos_organizador(IN p_organizer_id BIGINT UNSIGNED)
BEGIN
    SELECT e.*,COALESCE(SUM(tt.sold),0) AS tickets_sold,COALESCE(SUM(tt.capacity),0) AS ticket_capacity
    FROM events e LEFT JOIN ticket_types tt ON tt.event_id=e.id
    WHERE e.organizer_id=p_organizer_id GROUP BY e.id ORDER BY e.created_at DESC;
END
SQL;
        $sql[] = <<<'SQL'
CREATE PROCEDURE sp_reporte_ventas_organizador(IN p_organizer_id BIGINT UNSIGNED)
BEGIN
    SELECT e.id AS event_id,e.title,e.status,COUNT(DISTINCT o.id) AS orders_count,
      COALESCE(SUM(oi.quantity),0) AS tickets_sold,COALESCE(SUM(oi.subtotal),0) AS revenue
    FROM events e LEFT JOIN ticket_types tt ON tt.event_id=e.id
    LEFT JOIN order_items oi ON oi.ticket_type_id=tt.id
    LEFT JOIN orders o ON o.id=oi.order_id AND o.status='paid'
    WHERE e.organizer_id=p_organizer_id GROUP BY e.id,e.title,e.status ORDER BY e.start_at DESC;
END
SQL;

        foreach ($sql as $statement) {
            DB::unprepared($statement);
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->procedures) as $procedure) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$procedure}");
        }
    }
};
