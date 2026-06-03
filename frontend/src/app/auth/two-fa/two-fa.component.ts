import { Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';
import { ToastService } from '../../core/services/toast.service';

@Component({
  selector: 'app-two-fa',
  standalone: true,
  imports: [FormsModule, CommonModule],
  template: `
    <div class="auth-card fade-in">
      <h2 class="auth-title">Autenticação de Dois Fatores</h2>
      <p class="auth-subtitle">Insira o código gerado pela sua aplicação autenticadora</p>

      <div class="alert alert-error" *ngIf="error">
        <span class="alert-icon">✗</span> {{ error }}
      </div>

      <form (ngSubmit)="submit()" class="auth-form">
        <div class="form-group">
          <label class="form-label">Código 2FA</label>
          <input type="text" class="form-control text-center" [(ngModel)]="code" name="code"
                 required placeholder="000000" maxlength="6" inputmode="numeric"
                 style="font-size: 1.5rem; letter-spacing: 0.5rem; text-align: center;">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full" [disabled]="loading">
          <span class="spinner" *ngIf="loading"></span>
          {{ loading ? 'A verificar...' : 'Verificar' }}
        </button>
      </form>
    </div>
  `,
  styles: [`
    .auth-card { width: 100%; max-width: 400px; }
    .auth-title { font-size: 1.75rem; font-weight: 700; margin-bottom: 0.25rem; }
    .auth-subtitle { color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9375rem; }
    .auth-form { display: flex; flex-direction: column; }
  `]
})
export class TwoFaComponent {
  private auth = inject(AuthService);
  private toast = inject(ToastService);
  private router = inject(Router);
  code = '';
  loading = false;
  error = '';

  async submit(): Promise<void> {
    if (this.code.length !== 6) { this.error = 'O código deve ter 6 dígitos'; return; }
    this.loading = true; this.error = '';
    try {
      const res = await this.auth.verify2FA(this.code);
      if (res.success) {
        this.toast.success('2FA verificado');
        this.router.navigate(['/dashboard']);
      }
    } catch (e: any) {
      this.error = e?.error || 'Código inválido';
    } finally { this.loading = false; }
  }
}
