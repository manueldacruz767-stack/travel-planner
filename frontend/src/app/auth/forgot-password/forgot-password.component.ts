import { Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { CommonModule } from '@angular/common';
import { ApiService } from '../../core/services/api.service';

@Component({
  selector: 'app-forgot-password',
  standalone: true,
  imports: [FormsModule, RouterLink, CommonModule],
  template: `
    <div class="auth-card fade-in">
      <h2 class="auth-title">Recuperar Palavra-passe</h2>
      <p class="auth-subtitle">Receberá um email com instruções para redefinir a sua palavra-passe</p>

      <div class="alert alert-success" *ngIf="success">
        <span class="alert-icon">✓</span> {{ success }}
      </div>
      <div class="alert alert-error" *ngIf="error">
        <span class="alert-icon">✗</span> {{ error }}
      </div>

      <form (ngSubmit)="submit()" class="auth-form" *ngIf="!success">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" [(ngModel)]="email" name="email" required placeholder="seu@email.com">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full" [disabled]="loading">
          <span class="spinner" *ngIf="loading"></span>
          {{ loading ? 'A enviar...' : 'Enviar' }}
        </button>
      </form>

      <div class="auth-footer">
        <a routerLink="/auth/login" class="auth-link">Voltar ao login</a>
      </div>
    </div>
  `,
  styles: [`
    .auth-card { width: 100%; max-width: 400px; }
    .auth-title { font-size: 1.75rem; font-weight: 700; margin-bottom: 0.25rem; }
    .auth-subtitle { color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9375rem; }
    .auth-form { display: flex; flex-direction: column; }
    .auth-footer { display: flex; justify-content: center; margin-top: 1.5rem; font-size: 0.875rem; }
    .auth-link { color: var(--primary); cursor: pointer; }
  `]
})
export class ForgotPasswordComponent {
  private api = inject(ApiService);
  email = '';
  loading = false;
  error = '';
  success = '';

  async submit(): Promise<void> {
    if (!this.email) { this.error = 'Insira o seu email'; return; }
    this.loading = true; this.error = '';
    try {
      const res = await this.api.post('/forgot-password', { email: this.email });
      if (res.success) this.success = 'Se o email existir, receberá instruções em breve.';
    } catch (e: any) {
      this.success = 'Se o email existir, receberá instruções em breve.';
    } finally { this.loading = false; }
  }
}
