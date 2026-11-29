CREATE TABLE IF NOT EXISTS chauffeur_references (
 number BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_id CHAR(36) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO chauffeur_references(request_id)
 SELECT id FROM trip_requests WHERE JSON_UNQUOTE(JSON_EXTRACT(answers_json,'$.requestType'))='chauffeur' ORDER BY created_at,id;
