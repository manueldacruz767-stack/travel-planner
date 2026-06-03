import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../core/services/auth.service';
import { ToastService } from '../../core/services/toast.service';

@Component({
  selector: 'app-admin-destination-search',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">🔍 Pesquisar Destinos</h1>
        <p class="page-subtitle">Descubra quem mais viajou para um destino específico</p>
      </div>

      <div class="card mb-8">
        <div class="flex gap-4" style="max-width:500px;">
          <div class="flex-1">
            <input class="form-control form-control-lg" [(ngModel)]="destination" placeholder="Ex: Paris, Londres, ..." (keyup.enter)="search()">
          </div>
          <button class="btn btn-primary btn-lg" (click)="search()" [disabled]="!destination || loading">
            <span class="spinner" *ngIf="loading"></span> Pesquisar
          </button>
        </div>
      </div>

      <div class="loading-overlay" *ngIf="loading"><div class="spinner spinner-lg"></div></div>

      <ng-container *ngIf="result && !loading">
        <div class="grid grid-3 mb-8">
          <div class="card stat-mini">
            <span class="stat-mini-label">Destino</span>
            <span class="stat-mini-value">{{ result.destination }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Total Visitas</span>
            <span class="stat-mini-value">{{ result.total_visits }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Utilizadores Únicos</span>
            <span class="stat-mini-value">{{ result.unique_users }}</span>
          </div>
        </div>

        <div class="card" *ngIf="result.users?.length">
          <div class="card-header"><h3 class="card-title">👥 Utilizadores que visitaram {{ result.destination }}</h3></div>
          <div *ngFor="let u of result.users" class="user-card">
            <div class="user-card-header" (click)="u.expanded = !u.expanded">
              <div class="user-info">
                <span class="user-avatar-sm">{{ u.name[0] }}</span>
                <div>
                  <span class="font-bold">{{ u.name }}</span>
                  <span class="text-muted" style="font-size:0.8125rem;">{{ u.email }}</span>
                </div>
              </div>
              <div class="user-stats">
                <span class="badge badge-primary">{{ u.visit_count }} visitas</span>
                <span class="text-muted">{{ u.total_spent | number:'1.0-0' }} gastos</span>
                <span class="expand-icon">{{ u.expanded ? '▲' : '▼' }}</span>
              </div>
            </div>
            <div class="user-card-body" *ngIf="u.expanded">
              <div class="months-grid">
                <div *ngFor="let m of u.months" class="month-card">
                  <span class="month-label">{{ m.month }}</span>
                  <span class="month-count">{{ m.visit_count }} viagem{{ m.visit_count > 1 ? 'ns' : '' }}</span>
                  <span class="month-spent">{{ m.total_spent | number:'1.0-0' }}</span>
                </div>
              </div>
              <div class="empty-state" *ngIf="!u.months?.length">
                <p class="text-muted">Sem dados mensais</p>
              </div>
            </div>
          </div>
        </div>

        <div class="empty-state" *ngIf="result && !result.users?.length">
          <p class="text-muted">Nenhum utilizador visitou este destino</p>
        </div>
      </ng-container>
    </div>
  `,
  styles: [`
    .stat-mini { display: flex; flex-direction: column; gap: 0.25rem; }
    .stat-mini-label { font-size: 0.8125rem; color: var(--text-secondary); }
    .stat-mini-value { font-size: 1.5rem; font-weight: 700; }
    .user-card { border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 0.75rem; overflow: hidden; }
    .user-card-header { display: flex; align-items: center; justify-content: space-between; padding: 1rem; cursor: pointer; transition: background 0.15s; gap: 1rem; flex-wrap: wrap; }
    .user-card-header:hover { background: var(--gray-50); }
    [data-theme="dark"] .user-card-header:hover { background: var(--gray-100); }
    .user-info { display: flex; align-items: center; gap: 0.75rem; }
    .user-avatar-sm { width: 2.25rem; height: 2.25rem; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.875rem; flex-shrink: 0; }
    .user-stats { display: flex; align-items: center; gap: 1rem; }
    .expand-icon { color: var(--text-secondary); font-size: 0.75rem; }
    .user-card-body { padding: 0 1rem 1rem; border-top: 1px solid var(--border); }
    .months-grid { display: flex; flex-wrap: wrap; gap: 0.5rem; padding-top: 0.75rem; }
    .month-card { display: flex; flex-direction: column; align-items: center; padding: 0.625rem 1rem; background: var(--gray-50); border-radius: var(--radius); min-width: 100px; text-align: center; }
    [data-theme="dark"] .month-card { background: var(--gray-100); }
    .month-label { font-weight: 600; font-size: 0.8125rem; }
    .month-count { font-size: 0.875rem; color: var(--primary); font-weight: 500; }
    .month-spent { font-size: 0.75rem; color: var(--text-secondary); }
  `]
})
export class AdminDestinationSearchComponent {
  private auth = inject(AuthService);
  private toast = inject(ToastService);
  destination = '';
  loading = false;
  result: any = null;

  async search(): Promise<void> {
    if (!this.destination || this.destination.length < 2) {
      this.toast.warning('Digite pelo menos 2 caracteres');
      return;
    }
    this.loading = true;
    this.result = null;
    try {
      const res = await this.auth.getDestinationAnalytics(this.destination);
      if (res.success) this.result = res;
    } catch {} finally { this.loading = false; }
  }
}
