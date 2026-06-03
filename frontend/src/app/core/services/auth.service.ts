import { Injectable, inject } from '@angular/core';
import { Router } from '@angular/router';
import { ApiService } from './api.service';
import { TokenService } from './token.service';
import { ToastService } from './toast.service';
import { User, Travel, TravelStop, AdminStats, AuditLog, AdminNotification, PaginatedResponse, ApiResponse } from '../../shared/models';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private api = inject(ApiService);
  private tokenService = inject(TokenService);
  private toast = inject(ToastService);
  private router = inject(Router);

  get isAuthenticated(): boolean { return this.tokenService.isAuthenticated(); }
  get currentUser(): any { return this.tokenService.getUser(); }
  get isAdmin(): boolean { return this.currentUser?.role === 'admin' || this.currentUser?.role === 'moderator'; }

  async login(email: string, password: string): Promise<any> {
    const res = await this.api.post<ApiResponse<any>>('/login', { email, password });
    if (res.success) {
      this.tokenService.saveTokens(res.data.tokens);
      this.tokenService.saveUser(res.data.user);
      this.toast.success('Bem-vindo!', `Olá ${res.data.user.name}`);
      this.router.navigate(['/dashboard']);
    }
    return res;
  }

  async register(name: string, email: string, password: string, nationality?: string): Promise<any> {
    const body: any = { name, email, password };
    if (nationality) body.nationality = nationality;
    const res = await this.api.post<ApiResponse<any>>('/register', body);
    if (res.success) {
      this.tokenService.saveTokens(res.data.tokens);
      this.tokenService.saveUser(res.data.user);
      this.toast.success('Conta criada!', `Bem-vindo, ${name}`);
      this.router.navigate(['/dashboard']);
    }
    return res;
  }

  logout(): void {
    this.api.post('/logout').catch(() => {});
    this.tokenService.clearTokens();
    this.router.navigate(['/auth/login']);
  }

  async me(): Promise<any> {
    const res = await this.api.get<ApiResponse<any>>('/me');
    if (res.success) this.tokenService.saveUser(res.data.user);
    return res;
  }

  async changePassword(current: string, newPass: string): Promise<any> {
    return this.api.post<ApiResponse>('/change-password', { current_password: current, new_password: newPass });
  }

  async toggle2FA(): Promise<any> {
    return this.api.post<ApiResponse<any>>('/2fa/toggle');
  }

  async verify2FA(code: string): Promise<any> {
    return this.api.post<ApiResponse>('/2fa/verify', { code });
  }

  async updateProfile(data: any): Promise<any> {
    return this.api.put<ApiResponse>('/me', data);
  }

  async getTravels(): Promise<any> {
    return this.api.get<ApiResponse<any>>('/travels');
  }

  async getTravel(id: number): Promise<any> {
    return this.api.get<ApiResponse<any>>(`/travels/${id}`);
  }

  async getUpcomingTravels(): Promise<any> {
    return this.api.get<ApiResponse<any>>('/travels/upcoming');
  }

  async createTravel(data: any): Promise<any> {
    return this.api.post<ApiResponse<any>>('/travels', data);
  }

  async updateTravel(id: number, data: any): Promise<any> {
    return this.api.put<ApiResponse<any>>(`/travels/${id}`, data);
  }

  async deleteTravel(id: number): Promise<any> {
    return this.api.delete<ApiResponse>(`/travels/${id}`);
  }

  async duplicateTravel(id: number): Promise<any> {
    return this.api.post<ApiResponse<any>>(`/travels/${id}/duplicate`);
  }

  async addStop(travelId: number, data: any): Promise<any> {
    return this.api.post<ApiResponse>(`/travels/${travelId}/stops`, data);
  }

  async updateStop(travelId: number, stopId: number, data: any): Promise<any> {
    return this.api.put<ApiResponse>(`/travels/${travelId}/stops/${stopId}`, data);
  }

  async deleteStop(travelId: number, stopId: number): Promise<any> {
    return this.api.delete<ApiResponse>(`/travels/${travelId}/stops/${stopId}`);
  }

  // Itinerary
  async getItinerary(travelId: number): Promise<any> {
    return this.api.get(`/travels/${travelId}/itinerary`);
  }

  async addItineraryItem(travelId: number, data: any): Promise<any> {
    return this.api.post(`/travels/${travelId}/itinerary`, data);
  }

  async updateItineraryItem(travelId: number, itemId: number, data: any): Promise<any> {
    return this.api.put(`/travels/${travelId}/itinerary/${itemId}`, data);
  }

  async deleteItineraryItem(travelId: number, itemId: number): Promise<any> {
    return this.api.delete(`/travels/${travelId}/itinerary/${itemId}`);
  }

  // Expenses
  async getExpenses(travelId: number): Promise<any> {
    return this.api.get(`/travels/${travelId}/expenses`);
  }

  async addExpense(travelId: number, data: any): Promise<any> {
    return this.api.post(`/travels/${travelId}/expenses`, data);
  }

  async updateExpense(travelId: number, expenseId: number, data: any): Promise<any> {
    return this.api.put(`/travels/${travelId}/expenses/${expenseId}`, data);
  }

  async deleteExpense(travelId: number, expenseId: number): Promise<any> {
    return this.api.delete(`/travels/${travelId}/expenses/${expenseId}`);
  }

  // Photos
  async getPhotos(travelId: number): Promise<any> {
    return this.api.get(`/travels/${travelId}/photos`);
  }

  async addPhoto(travelId: number, data: any): Promise<any> {
    return this.api.post(`/travels/${travelId}/photos`, data);
  }

  async deletePhoto(travelId: number, photoId: number): Promise<any> {
    return this.api.delete(`/travels/${travelId}/photos/${photoId}`);
  }

  async getWeather(city: string, country?: string): Promise<any> {
    return this.api.get('/weather/current', { city, ...(country ? { country } : {}) });
  }

  async getForecast(city: string, country?: string): Promise<any> {
    return this.api.get('/weather/forecast', { city, ...(country ? { country } : {}) });
  }

  async geocode(destination: string): Promise<any> {
    return this.api.get('/geocode', { destination });
  }

  async searchPlaces(query: string, near?: string): Promise<any> {
    return this.api.get('/places/search', { query, ...(near ? { near } : {}) });
  }

  async getExchangeRates(base?: string): Promise<any> {
    return this.api.get('/exchange/rates', { ...(base ? { base } : {}) });
  }

  async convertCurrency(from: string, to: string, amount: number): Promise<any> {
    return this.api.get('/exchange/convert', { from, to, amount: String(amount) });
  }

  async toggleFavorite(data: any): Promise<any> {
    return this.api.post<ApiResponse<any>>('/favorites', data);
  }

  async getFavorites(): Promise<any> {
    return this.api.get<ApiResponse<any>>('/favorites');
  }

  async getAdminUsers(page = 1, filters?: any): Promise<any> {
    return this.api.get<PaginatedResponse<any>>('/admin/users', { page: String(page), ...filters });
  }

  async createUser(data: any): Promise<any> {
    return this.api.post<ApiResponse<any>>('/admin/users', data);
  }

  async getUserDetail(id: number): Promise<any> {
    return this.api.get<ApiResponse<any>>(`/admin/users/${id}`);
  }

  async getUserStats(id: number): Promise<any> {
    return this.api.get<any>(`/admin/users/${id}/stats`);
  }

  async activateUser(id: number): Promise<any> {
    return this.api.post<ApiResponse>(`/admin/users/${id}/activate`);
  }

  async blockUser(id: number): Promise<any> {
    return this.api.post<ApiResponse>(`/admin/users/${id}/block`);
  }

  async suspendUser(id: number, data: any): Promise<any> {
    return this.api.post<ApiResponse>(`/admin/users/${id}/suspend`, data);
  }

  async resetUserPassword(id: number): Promise<any> {
    return this.api.post<ApiResponse<any>>(`/admin/users/${id}/reset-password`);
  }

  async deleteUser(id: number): Promise<any> {
    return this.api.delete<ApiResponse>(`/admin/users/${id}`);
  }

  async getPromotions(): Promise<any> {
    return this.api.get('/promotions');
  }

  async getMyTopDestinations(): Promise<any> {
    return this.api.get<any>('/travels/top-destinations');
  }

  async getDashboardMetrics(): Promise<any> {
    return this.api.get<ApiResponse<any>>('/admin/analytics/dashboard');
  }

  async getUserGrowth(days = 30): Promise<any> {
    return this.api.get('/admin/analytics/users', { days: String(days) });
  }

  async getTopDestinations(): Promise<any> {
    return this.api.get('/admin/analytics/destinations');
  }

  async getDemographicsAnalytics(): Promise<any> {
    return this.api.get('/admin/analytics/demographics');
  }

  async getCountryDeepDive(country: string): Promise<any> {
    return this.api.get('/admin/analytics/country-deep-dive', { country });
  }

  async getDestinationAnalytics(destination: string): Promise<any> {
    return this.api.get('/admin/analytics/destination', { destination });
  }

  async getApiPerformance(): Promise<any> {
    return this.api.get('/admin/analytics/api');
  }

  async getLogs(page = 1, filters?: any): Promise<any> {
    return this.api.get('/admin/logs', { page: String(page), ...filters });
  }

  async getLogDetail(id: number): Promise<any> {
    return this.api.get<ApiResponse<any>>(`/admin/logs/${id}`);
  }

  async sendNotification(data: any): Promise<any> {
    return this.api.post<ApiResponse>('/admin/notifications/send', data);
  }

  async getNotificationHistory(page = 1): Promise<any> {
    return this.api.get('/admin/notifications/history', { page: String(page) });
  }

  async getAdminConfig(): Promise<any> {
    return this.api.get('/admin/config');
  }

  async clearCache(): Promise<any> {
    return this.api.post<ApiResponse>('/admin/cache/clear');
  }
}
