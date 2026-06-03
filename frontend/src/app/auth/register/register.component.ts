import { Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';

const NATIONALITIES = [
  'Português', 'Brasileiro', 'Espanhol', 'Francês', 'Italiano', 'Alemão',
  'Inglês', 'Americano', 'Canadiano', 'Argentino', 'Chileno', 'Colombiano',
  'Mexicano', 'Japonês', 'Chinês', 'Indiano', 'Australiano', 'Sul-Africano',
  'Angolano', 'Moçambicano', 'Cabo-verdiano', 'Guineense', 'Outro',
];

@Component({
  selector: 'app-register',
  standalone: true,
  imports: [FormsModule, RouterLink, CommonModule],
  template: `
    <div class="auth-card fade-in">
      <h2 class="auth-title">Criar Conta</h2>
      <p class="auth-subtitle">Registe-se para começar a planear</p>

      <div class="alert alert-error" *ngIf="error">
        <span class="alert-icon">✗</span> {{ error }}
      </div>

      <form (ngSubmit)="submit()" class="auth-form">
        <div class="form-group">
          <label class="form-label">Nome</label>
          <input type="text" class="form-control" [(ngModel)]="name" name="name" required placeholder="O seu nome">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" [(ngModel)]="email" name="email" required placeholder="seu@email.com">
        </div>
        <div class="form-group">
          <label class="form-label">Nacionalidade</label>
          <select class="form-control" [(ngModel)]="nationality" name="nationality">
            <option value="">Selecione...</option>
            <option *ngFor="let n of nationalities" [value]="n">{{ n }}</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Palavra-passe</label>
          <input type="password" class="form-control" [(ngModel)]="password" name="password" required placeholder="Mínimo 6 caracteres" minlength="6">
        </div>
        <div class="form-group">
          <label class="form-label">Confirmar Palavra-passe</label>
          <input type="password" class="form-control" [(ngModel)]="confirmPassword" name="confirmPassword" required placeholder="Repita a palavra-passe">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-full" [disabled]="loading">
          <span class="spinner" *ngIf="loading"></span>
          {{ loading ? 'A registar...' : 'Criar Conta' }}
        </button>
      </form>

      <div class="auth-footer">
        <span class="text-muted">Já tem conta?</span>
        <a routerLink="/auth/login" class="auth-link">Entrar</a>
      </div>
    </div>
  `,
  styles: [`
    .auth-card { width: 100%; max-width: 400px; }
    .auth-title { font-size: 1.75rem; font-weight: 700; margin-bottom: 0.25rem; }
    .auth-subtitle { color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9375rem; }
    .auth-form { display: flex; flex-direction: column; }
    .auth-footer { display: flex; justify-content: center; gap: 0.5rem; margin-top: 1.5rem; font-size: 0.875rem; align-items: center; }
    .auth-link { color: var(--primary); cursor: pointer; }
  `]
})
export class RegisterComponent {
  private auth = inject(AuthService);
  nationalities = NATIONALITIES;
  name = '';
  email = '';
  nationality = '';
  password = '';
  confirmPassword = '';
  loading = false;
  error = '';

  async submit(): Promise<void> {
    if (!this.name || !this.email || !this.password) { this.error = 'Preencha todos os campos'; return; }
    if (this.password.length < 6) { this.error = 'A palavra-passe deve ter pelo menos 6 caracteres'; return; }
    if (this.password !== this.confirmPassword) { this.error = 'Palavras-passe não coincidem'; return; }
    this.loading = true; this.error = '';
    try {
      await this.auth.register(this.name, this.email, this.password, this.nationality || undefined);
    } catch (e: any) {
      this.error = e?.error || 'Erro ao registar';
    } finally { this.loading = false; }
  }
}
