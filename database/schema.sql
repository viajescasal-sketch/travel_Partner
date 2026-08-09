-- =====================================================================
--  Viajes Casal - CRM de Reservas y Confirmaciones
--  Esquema de base de datos MySQL
--  Importar este archivo desde phpMyAdmin (Hostinger hPanel > Bases de
--  datos > phpMyAdmin) en la base de datos vacia que hayas creado.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Usuarios del sistema (Admin / Agente)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120)        NOT NULL,
    email           VARCHAR(160)        NOT NULL UNIQUE,
    password_hash   VARCHAR(255)        NOT NULL,
    role            ENUM('admin','agente') NOT NULL DEFAULT 'agente',
    phone           VARCHAR(40)         NULL,
    active          TINYINT(1)          NOT NULL DEFAULT 1,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Configuracion general de la agencia (clave/valor), editable desde
-- el panel de Admin: logo, contactos, redes sociales, colores, etc.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    setting_key     VARCHAR(80)  NOT NULL PRIMARY KEY,
    setting_value   TEXT         NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Catalogo de hoteles (para autocompletar reservas rapidamente)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hotels (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(160) NOT NULL,
    stars               TINYINT UNSIGNED NOT NULL DEFAULT 5,
    destination         VARCHAR(120) NULL,
    address             VARCHAR(255) NULL,
    phone               VARCHAR(40)  NULL,
    default_meal_plan   VARCHAR(120) NULL,
    default_check_in    VARCHAR(20)  NULL DEFAULT '15:00 hrs',
    default_check_out   VARCHAR(20)  NULL DEFAULT '12:00 hrs',
    image_path          VARCHAR(255) NULL,
    highlights          TEXT         NULL COMMENT 'Un dato destacable por linea',
    active              TINYINT(1)   NOT NULL DEFAULT 1,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Catalogo de aerolineas
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS airlines (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    phone       VARCHAR(40)  NULL,
    logo_path   VARCHAR(255) NULL,
    active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Reservas / Confirmaciones de servicio
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservations (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio                   VARCHAR(40)  NOT NULL UNIQUE,
    status                  ENUM('borrador','confirmada','cancelada') NOT NULL DEFAULT 'borrador',
    created_by              INT UNSIGNED NULL,

    -- Cliente
    client_name             VARCHAR(160) NOT NULL,
    client_email            VARCHAR(160) NULL,
    client_phone            VARCHAR(40)  NULL,
    passengers_count        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    destination              VARCHAR(160) NOT NULL,
    start_date               DATE NULL,
    end_date                 DATE NULL,

    -- Vuelo
    airline_id               INT UNSIGNED NULL,
    airline_name              VARCHAR(120) NULL,
    booking_reference          VARCHAR(60)  NULL,
    flight_out_number           VARCHAR(40)  NULL,
    flight_out_route             VARCHAR(80)  NULL,
    flight_out_date               DATE NULL,
    flight_out_departure           VARCHAR(20)  NULL,
    flight_out_arrival               VARCHAR(20)  NULL,
    flight_ret_number             VARCHAR(40)  NULL,
    flight_ret_route                VARCHAR(80)  NULL,
    flight_ret_date                   DATE NULL,
    flight_ret_departure               VARCHAR(20)  NULL,
    flight_ret_arrival                   VARCHAR(20)  NULL,
    baggage_info                          VARCHAR(255) NULL,

    -- Hotel
    hotel_id                    INT UNSIGNED NULL,
    hotel_name_override          VARCHAR(160) NULL,
    hotel_stars_override           TINYINT UNSIGNED NULL,
    room_type                        VARCHAR(120) NULL,
    check_in_date                      DATE NULL,
    check_in_time                        VARCHAR(20) NULL,
    check_out_date                         DATE NULL,
    check_out_time                           VARCHAR(20) NULL,
    meal_plan                                  VARCHAR(120) NULL,
    hotel_highlights                             TEXT NULL,

    -- Traslado de ida
    transfer_in_origin           VARCHAR(160) NULL,
    transfer_in_destination        VARCHAR(160) NULL,
    transfer_in_date                 DATE NULL,
    transfer_in_time                   VARCHAR(20) NULL,
    transfer_in_operator                 VARCHAR(120) NULL,
    transfer_in_contact                    VARCHAR(60) NULL,

    -- Traslado de regreso
    transfer_out_origin          VARCHAR(160) NULL,
    transfer_out_destination       VARCHAR(160) NULL,
    transfer_out_date                DATE NULL,
    transfer_out_time                  VARCHAR(20) NULL,
    transfer_out_operator                VARCHAR(120) NULL,
    transfer_out_contact                   VARCHAR(60) NULL,

    -- Servicios incluidos (flags)
    svc_flight                TINYINT(1) NOT NULL DEFAULT 1,
    svc_hotel                 TINYINT(1) NOT NULL DEFAULT 1,
    svc_transfers              TINYINT(1) NOT NULL DEFAULT 1,
    svc_activities              TINYINT(1) NOT NULL DEFAULT 0,
    svc_insurance                TINYINT(1) NOT NULL DEFAULT 0,
    svc_travel_partner              TINYINT(1) NOT NULL DEFAULT 1,

    -- Seguro de viaje
    insurance_provider          VARCHAR(120) NULL,
    insurance_phone               VARCHAR(40)  NULL,
    insurance_policy                VARCHAR(60)  NULL,

    -- Notas
    important_notes              TEXT NULL COMMENT 'Ej. cuota de saneamiento ambiental, visible en el PDF',
    internal_notes                 TEXT NULL COMMENT 'Notas privadas del CRM, NO se muestran en el PDF',

    -- Comercial
    total_amount                    DECIMAL(12,2) NULL,
    currency                          VARCHAR(10) NOT NULL DEFAULT 'MXN',
    payment_status                      ENUM('pendiente','parcial','pagado') NOT NULL DEFAULT 'pendiente',

    created_at                            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_res_user    FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE SET NULL,
    CONSTRAINT fk_res_hotel   FOREIGN KEY (hotel_id)   REFERENCES hotels(id)  ON DELETE SET NULL,
    CONSTRAINT fk_res_airline FOREIGN KEY (airline_id) REFERENCES airlines(id) ON DELETE SET NULL,
    INDEX idx_client_name (client_name),
    INDEX idx_status (status),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Actividades / tours asociados a una reserva (1 a muchos)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservation_activities (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id  INT UNSIGNED NOT NULL,
    name            VARCHAR(160) NOT NULL,
    activity_date   DATE NULL,
    activity_time   VARCHAR(20) NULL,
    notes           VARCHAR(255) NULL,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_act_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- Datos iniciales
-- =====================================================================

-- Usuario administrador por defecto
--   correo:    admin@viajescasal.com
--   password:  CambiaEstaClave123!
-- IMPORTANTE: inicia sesion y cambia la contrasena de inmediato desde
-- Admin > Usuarios.
INSERT INTO users (name, email, password_hash, role, active)
VALUES (
    'Administrador',
    'admin@viajescasal.com',
    '$2y$12$K9Er934wWlEniKgaYYGx1OGNoOMhHvZktXYtWOO75sJckOKRzPIH.',
    'admin',
    1
)
ON DUPLICATE KEY UPDATE email = email;

-- Configuracion inicial de la agencia (se edita despues desde el panel)
INSERT INTO settings (setting_key, setting_value) VALUES
    ('agency_name', 'Viajes Casal'),
    ('logo_path', ''),
    ('hero_image_path', ''),
    ('primary_color', '#0b4f5c'),
    ('secondary_color', '#e7dcc8'),
    ('accent_color', '#c79a4b'),
    ('whatsapp_phone', '+52 998 123 4567'),
    ('emergency_phone', '+52 998 987 6543'),
    ('website', 'viajescasal.com'),
    ('instagram', ''),
    ('facebook', ''),
    ('tiktok', ''),
    ('youtube', ''),
    ('terms_url', ''),
    ('review_url', ''),
    ('footer_note', 'Gracias por viajar con nosotros. Estamos contigo antes, durante y despues de tu viaje.')
ON DUPLICATE KEY UPDATE setting_key = setting_key;
