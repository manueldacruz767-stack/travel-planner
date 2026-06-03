export interface ApiResponse<T = any> {
  success: boolean;
  data?: T;
  error?: string;
  errors?: Record<string, string[]>;
  message?: string;
}

export interface PaginatedResponse<T> {
  data: T[];
  total: number;
  page: number;
  pages: number;
}

export interface User {
  id: number;
  name: string;
  email: string;
  avatar?: string;
  role: 'user' | 'admin' | 'moderator';
  status: 'active' | 'blocked' | 'suspended';
  email_verified_at?: string;
  last_login_at?: string;
  created_at: string;
  updated_at: string;
}

export interface Travel {
  id: number;
  user_id: number;
  title?: string;
  destination: string;
  description?: string;
  start_date: string;
  end_date: string;
  budget: number;
  currency: string;
  status: 'planning' | 'confirmed' | 'in_progress' | 'completed' | 'cancelled';
  cover_image?: string;
  is_public: boolean;
  tags?: string[];
  notes?: string;
  created_at: string;
  updated_at: string;
}

export interface TravelStop {
  id: number;
  travel_id: number;
  name: string;
  description?: string;
  latitude?: number;
  longitude?: number;
  address?: string;
  place_id?: string;
  arrival_date?: string;
  departure_date?: string;
  stop_order: number;
  accommodation?: string;
  notes?: string;
}

export interface AuthTokens {
  access_token: string;
  refresh_token: string;
  expires_in: number;
}

export interface AdminStats {
  totalUsers: number;
  activeUsers: number;
  newUsersThisPeriod: number;
  totalTrips: number;
  tripsThisPeriod: number;
  apiCallsThisPeriod: number;
  errorRate: number;
  systemUptime: number;
}

export interface AuditLog {
  id: number;
  user_id?: number;
  action: string;
  model_type?: string;
  model_id?: number;
  changes?: any;
  ip_address?: string;
  user_agent?: string;
  status: string;
  created_at: string;
  user_name?: string;
}

export interface AdminNotification {
  id: number;
  user_id?: number;
  title: string;
  message: string;
  type: 'info' | 'warning' | 'alert' | 'newsletter';
  read_at?: string;
  created_at: string;
  user_name?: string;
}

export interface Favorite {
  id: number;
  user_id: number;
  place_id: string;
  place_name: string;
  place_category?: string;
  latitude?: number;
  longitude?: number;
  address?: string;
  notes?: string;
  created_at: string;
}
