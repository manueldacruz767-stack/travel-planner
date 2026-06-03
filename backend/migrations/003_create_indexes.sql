-- Performance: Database Indexes (new ones not in 001_create_tables)

CREATE INDEX idx_users_created_at ON users(created_at);
CREATE INDEX idx_travels_destination ON travels(destination);
CREATE INDEX idx_travels_created_at ON travels(created_at);
CREATE INDEX idx_travels_start_date ON travels(start_date);
CREATE INDEX idx_travel_stops_order ON travel_stops(travel_id, stop_order);
CREATE INDEX idx_favorites_user_id ON favorites(user_id);
CREATE INDEX idx_favorites_place_id ON favorites(place_id);
CREATE INDEX idx_favorites_user_place ON favorites(user_id, place_id);
CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX idx_audit_logs_action ON audit_logs(action);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at);
CREATE INDEX idx_password_resets_email ON password_resets(email);
CREATE INDEX idx_password_resets_token ON password_resets(token);
CREATE INDEX idx_password_resets_expires ON password_resets(expires_at);
