import { Injectable, inject } from '@angular/core';
import { Router } from '@angular/router';
import { environment } from '../../../environments/environment';
import { TokenService } from './token.service';
import { ToastService } from './toast.service';

@Injectable({ providedIn: 'root' })
export class ApiService {
  protected baseUrl = environment.apiUrl;
  protected token = inject(TokenService);
  protected toast = inject(ToastService);
  protected router = inject(Router);

  protected headers(extra: Record<string, string> = {}): Record<string, string> {
    const h: Record<string, string> = { 'Content-Type': 'application/json', ...extra };
    const t = this.token.getAccessToken();
    if (t) h['Authorization'] = `Bearer ${t}`;
    return h;
  }

  protected async request<T>(method: string, path: string, body?: any, params?: Record<string, string>): Promise<T> {
    let url = `${this.baseUrl}${path}`;
    if (params) {
      const search = new URLSearchParams(params).toString();
      url += `?${search}`;
    }
    const options: RequestInit = { method, headers: this.headers() };
    if (body) options.body = JSON.stringify(body);

    try {
      const response = await fetch(url, options);
      const data = await response.json();

      if (!response.ok) {
        if (response.status === 401) {
          this.token.clearTokens();
          this.toast.error('Sessão expirada', 'Faça login novamente');
          this.router.navigate(['/auth/login']);
        } else if (response.status === 403) {
          this.toast.error('Acesso negado');
        } else if (response.status === 429) {
          this.toast.warning('Muitas requisições', 'Aguarde um momento');
        }
        throw { status: response.status, ...data };
      }
      return data;
    } catch (e: any) {
      if (e?.status) throw e;
      this.toast.error('Erro de conexão', 'Verifique sua internet');
      throw { status: 0, error: 'Erro de conexão' };
    }
  }

  get<T>(path: string, params?: Record<string, string>) { return this.request<T>('GET', path, undefined, params); }
  post<T>(path: string, body?: any) { return this.request<T>('POST', path, body); }
  put<T>(path: string, body?: any) { return this.request<T>('PUT', path, body); }
  delete<T>(path: string) { return this.request<T>('DELETE', path); }
}
