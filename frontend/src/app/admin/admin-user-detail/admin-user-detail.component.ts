import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-admin-user-detail',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <div>
          <a routerLink="/admin/users" class="text-muted" style="font-size:0.875rem;">← Voltar</a>
          <h1 class="page-title">{{ user?.name || 'Utilizador' }}</h1>
          <p class="page-subtitle">{{ user?.email }} · 
            <span class="badge" [ngClass]="user?.role === 'admin' ? 'badge-warning' : user?.role === 'moderator' ? 'badge-primary' : 'badge-success'">{{ user?.role }}</span>
          </p>
        </div>
      </div>

      <div class="loading-overlay" *ngIf="!stats"><div class="spinner spinner-lg"></div></div>

      <ng-container *ngIf="stats">
        <div class="grid grid-5 mb-8">
          <div class="card stat-mini">
            <span class="stat-mini-label">Total Viagens</span>
            <span class="stat-mini-value">{{ stats.total_travels }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Total Dias</span>
            <span class="stat-mini-value">{{ stats.total_days }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Total Paragens</span>
            <span class="stat-mini-value">{{ stats.total_stops }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Orçamento Total</span>
            <span class="stat-mini-value">{{ stats.budget?.total_budget | number:'1.0-0' }} {{ stats.currency_breakdown?.[0]?.currency || 'EUR' }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Méd. por Viagem</span>
            <span class="stat-mini-value">{{ stats.budget?.avg_budget | number:'1.0-0' }}</span>
          </div>
        </div>

        <div class="grid grid-2 mb-8">
          <div class="card">
            <div class="card-header"><h3 class="card-title">🏆 Destinos Mais Visitados</h3></div>
            <div *ngIf="stats.top_destinations?.length; else noData">
              <div *ngFor="let d of stats.top_destinations; let i = index" class="dest-item">
                <span class="dest-rank">{{ i + 1 }}</span>
                <div class="dest-info">
                  <span class="font-bold">{{ d.destination }}</span>
                  <span class="text-muted" style="font-size:0.8125rem;">{{ d.country }} · {{ d.visits }}x · {{ d.total_budget | number:'1.0-0' }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title">⬇ Destinos Menos Visitados</h3></div>
            <div *ngIf="stats.least_visited?.length; else noData">
              <div *ngFor="let d of stats.least_visited; let i = index" class="dest-item">
                <span class="dest-rank dest-rank-low">{{ i + 1 }}</span>
                <div class="dest-info">
                  <span class="font-bold">{{ d.destination }}</span>
                  <span class="text-muted" style="font-size:0.8125rem;">{{ d.country }} · {{ d.visits }}x · {{ d.total_budget | number:'1.0-0' }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-3 mb-8">
          <div class="card">
            <div class="card-header"><h3 class="card-title">📊 Estado das Viagens</h3></div>
            <div *ngIf="stats.status_breakdown?.length; else noData">
              <div *ngFor="let s of stats.status_breakdown" class="status-row">
                <span class="badge" [ngClass]="s.status === 'completed' ? 'badge-success' : s.status === 'confirmed' ? 'badge-primary' : 'badge-secondary'">{{ s.status }}</span>
                <span>{{ s.count }} viagens</span>
                <span class="text-muted">{{ s.total_budget | number:'1.0-0' }}</span>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title">💱 Moedas Usadas</h3></div>
            <div *ngIf="stats.currency_breakdown?.length; else noData">
              <div *ngFor="let c of stats.currency_breakdown" class="status-row">
                <span class="badge badge-info">{{ c.currency }}</span>
                <span>{{ c.count }} viagens</span>
                <span class="text-muted">{{ c.total_budget | number:'1.0-0' }}</span>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title">💰 Orçamento</h3></div>
            <div class="budget-grid" *ngIf="stats.budget">
              <div><span class="text-muted">Mín:</span> <strong>{{ stats.budget.min_budget | number:'1.0-0' }}</strong></div>
              <div><span class="text-muted">Máx:</span> <strong>{{ stats.budget.max_budget | number:'1.0-0' }}</strong></div>
              <div><span class="text-muted">Média:</span> <strong>{{ stats.budget.avg_budget | number:'1.0-0' }}</strong></div>
              <div><span class="text-muted">Total:</span> <strong>{{ stats.budget.total_budget | number:'1.0-0' }}</strong></div>
            </div>
          </div>
        </div>

        <div class="grid grid-2 mb-8">
          <div class="card">
            <div class="card-header"><h3 class="card-title">📅 Dias por Destino</h3></div>
            <div *ngIf="stats.days_by_destination?.length; else noData">
              <div class="table-wrapper">
                <table>
                  <thead>
                    <tr><th>Destino</th><th>País</th><th>Visitas</th><th>Dias</th><th>Gasto</th><th>€/dia</th></tr>
                  </thead>
                  <tbody>
                    <tr *ngFor="let d of stats.days_by_destination">
                      <td class="font-bold">{{ d.destination }}</td>
                      <td>{{ d.country }}</td>
                      <td>{{ d.visits }}</td>
                      <td><strong>{{ d.total_days }}</strong></td>
                      <td>{{ d.total_budget | number:'1.0-0' }}</td>
                      <td class="text-muted">{{ d.avg_budget_per_day | number:'1.0-0' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title">🌍 Dias por País</h3></div>
            <div *ngIf="stats.days_by_country?.length; else noData">
              <div class="table-wrapper">
                <table>
                  <thead>
                    <tr><th>País</th><th>Visitas</th><th>Dias</th><th>Gasto</th></tr>
                  </thead>
                  <tbody>
                    <tr *ngFor="let c of stats.days_by_country">
                      <td class="font-bold">{{ c.country }}</td>
                      <td>{{ c.visits }}</td>
                      <td><strong>{{ c.total_days }}</strong></td>
                      <td>{{ c.total_budget | number:'1.0-0' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">📅 Últimas Viagens</h3></div>
          <div class="table-wrapper" *ngIf="stats.recent_travels?.length; else noData">
            <table>
              <thead>
                <tr><th>Destino</th><th>País</th><th>Datas</th><th>Orçamento</th><th>Estado</th></tr>
              </thead>
              <tbody>
                <tr *ngFor="let t of stats.recent_travels">
                  <td class="font-bold">{{ t.destination }}</td>
                  <td>{{ t.country }}</td>
                  <td class="text-muted">{{ t.start_date ? (t.start_date.substring(0,10)) : '-' }} → {{ t.end_date ? (t.end_date.substring(0,10)) : '-' }}</td>
                  <td>{{ t.budget | number:'1.0-0' }} {{ t.currency }}</td>
                  <td><span class="badge" [ngClass]="t.status === 'completed' ? 'badge-success' : t.status === 'confirmed' ? 'badge-primary' : 'badge-secondary'">{{ t.status }}</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </ng-container>
    </div>

    <ng-template #noData>
      <div class="empty-state"><p class="text-muted">Sem dados disponíveis</p></div>
    </ng-template>
  `,
  styles: [`
    .stat-mini { display: flex; flex-direction: column; gap: 0.25rem; }
    .stat-mini-label { font-size: 0.8125rem; color: var(--text-secondary); }
    .stat-mini-value { font-size: 1.5rem; font-weight: 700; }
    .dest-item { display: flex; align-items: center; gap: 1rem; padding: 0.625rem 0; }
    .dest-item + .dest-item { border-top: 1px solid var(--border); }
    .dest-rank { width: 1.75rem; height: 1.75rem; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8125rem; flex-shrink: 0; }
    .dest-rank-low { background: #fee2e2; color: #991b1b; }
    .dest-info { flex: 1; display: flex; flex-direction: column; }
    .status-row { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; font-size: 0.875rem; }
    .status-row + .status-row { border-top: 1px solid var(--border); }
    .status-row > :last-child { margin-left: auto; }
    .budget-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
    .budget-grid div { padding: 0.5rem 0; }
    [data-theme="dark"] .dest-rank-low { background: #7f1d1d; color: #fca5a5; }
  `]
})
export class AdminUserDetailComponent implements OnInit {
  private auth = inject(AuthService);
  private route = inject(ActivatedRoute);
  user: any = null;
  stats: any = null;
  userId = 0;

  ngOnInit(): void {
    this.userId = Number(this.route.snapshot.paramMap.get('id'));
    if (this.userId) this.loadStats();
  }

  async loadStats(): Promise<void> {
    try {
      const res = await this.auth.getUserStats(this.userId);
      if (res.success) {
        this.user = res.user;
        this.stats = res.stats;
      }
    } catch {}
  }
}
