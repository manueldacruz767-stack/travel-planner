import { Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [FormsModule, RouterLink, CommonModule],
  template: `
    <div class="auth-card fade-in">
      <h2 class="auth-title">Entrar</h2>
      <p class="auth-subtitle">Aceda à sua conta Travel Planner</p>

      <div class="alert alert-error" *ngIf="error">
        <span class="alert-icon">✗</span> {{ error }}
      </div>

      <form (ngSubmit)="submit()" class="auth-form">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" [(ngModel)]="email" name="email" required placeholder="seu@email.com" autocomplete="email">
        </div>
        <div class="form-group">
          <label class="form-label">Palavra-passe</label>
          <input type="password" class="form-control" [(ngModel)]="password" name="password" required placeholder="••••••" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full" [disabled]="loading">
          <span class="spinner" *ngIf="loading"></span>
          {{ loading ? 'A entrar...' : 'Entrar' }}
        </button>
      </form>

      <div class="auth-footer">
        <a routerLink="/auth/register" class="auth-link">Criar conta</a>
        <a routerLink="/auth/forgot-password" class="auth-link">Esqueceu-se da palavra-passe?</a>
      </div>
    </div>
  `,
  styles: [`
    .auth-card { width: 100%; max-width: 400px; }
    .auth-title { font-size: 1.75rem; font-weight: 700; margin-bottom: 0.25rem; }
    .auth-subtitle { color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9375rem; }
    .auth-form { display: flex; flex-direction: column; gap: 0.25rem; }
    .auth-footer { display: flex; justify-content: space-between; margin-top: 1.5rem; font-size: 0.875rem; }
    .auth-link { color: var(--primary); cursor: pointer; }
  `]
})
export class LoginComponent {
  private auth = inject(AuthService);
  email = '';
  password = '';
  loading = false;
  error = '';

  async submit(): Promise<void> {
    if (!this.email || !this.password) { this.error = 'Preencha todos os campos'; return; }
    this.loading = true; this.error = '';
    try {
      await this.auth.login(this.email, this.password);
    } catch (e: any) {
      this.error = e?.error || 'Erro ao fazer login';
    } finally { this.loading = false; }
  }
}
