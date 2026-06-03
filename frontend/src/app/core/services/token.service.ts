import { Injectable } from '@angular/core';

export interface TokenPair {
  access_token: string;
  refresh_token: string;
  expires_in: number;
}

@Injectable({ providedIn: 'root' })
export class TokenService {
  private readonly STORAGE_KEY = 'auth_tokens';
  private readonly USER_KEY = 'auth_user';

  saveTokens(tokens: TokenPair): void {
    localStorage.setItem(this.STORAGE_KEY, JSON.stringify(tokens));
  }

  getTokens(): TokenPair | null {
    try {
      const data = localStorage.getItem(this.STORAGE_KEY);
      return data ? JSON.parse(data) : null;
    } catch { return null; }
  }

  getAccessToken(): string | null {
    return this.getTokens()?.access_token ?? null;
  }

  getRefreshToken(): string | null {
    return this.getTokens()?.refresh_token ?? null;
  }

  clearTokens(): void {
    localStorage.removeItem(this.STORAGE_KEY);
    localStorage.removeItem(this.USER_KEY);
  }

  saveUser(user: any): void {
    localStorage.setItem(this.USER_KEY, JSON.stringify(user));
  }

  getUser(): any {
    try {
      const data = localStorage.getItem(this.USER_KEY);
      return data ? JSON.parse(data) : null;
    } catch { return null; }
  }

  isAuthenticated(): boolean {
    return !!this.getAccessToken();
  }
}
