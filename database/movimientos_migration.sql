-- Ejecutar una sola vez en una base existente antes de publicar.
-- Conserva todos los registros anteriores.
ALTER TABLE armamento
  ADD COLUMN id_usuario_actual int DEFAULT NULL,
  ADD COLUMN fecha_asignacion datetime DEFAULT NULL,
  ADD CONSTRAINT fk_armamento_usuario_actual FOREIGN KEY (id_usuario_actual) REFERENCES usuarios(id_usuario);

CREATE TABLE IF NOT EXISTS movimiento_armamento (
  id_movimiento int NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_arma int NOT NULL,
  id_usuario_origen int DEFAULT NULL,
  id_usuario_destino int DEFAULT NULL,
  tipo_movimiento enum('Asignación','Devolución','Traslado','Mantenimiento') NOT NULL,
  destino enum('Personal','Consola','Mantenimiento') NOT NULL,
  estado enum('Pendiente','Aprobado','Rechazado','Completado') NOT NULL DEFAULT 'Pendiente',
  observaciones text,
  solicitado_por varchar(100) DEFAULT NULL,
  aprobado_por varchar(100) DEFAULT NULL,
  fecha_solicitud datetime DEFAULT CURRENT_TIMESTAMP,
  fecha_resolucion datetime DEFAULT NULL,
  FOREIGN KEY (id_arma) REFERENCES armamento(id_arma),
  FOREIGN KEY (id_usuario_origen) REFERENCES usuarios(id_usuario),
  FOREIGN KEY (id_usuario_destino) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE inspeccion_vehiculos
  MODIFY COLUMN tipo_inspeccion enum('Recepción','Entrega','Traslado') NOT NULL DEFAULT 'Recepción',
  ADD COLUMN destino_tipo enum('Personal','Consola','Mantenimiento') DEFAULT NULL,
  ADD COLUMN id_usuario_destino int DEFAULT NULL,
  ADD COLUMN estado_movimiento enum('Completado','Pendiente','Aprobado','Rechazado') NOT NULL DEFAULT 'Completado',
  ADD COLUMN aprobado_por varchar(100) DEFAULT NULL,
  ADD COLUMN fecha_resolucion datetime DEFAULT NULL,
  ADD CONSTRAINT fk_inspeccion_usuario_destino FOREIGN KEY (id_usuario_destino) REFERENCES usuarios(id_usuario);
