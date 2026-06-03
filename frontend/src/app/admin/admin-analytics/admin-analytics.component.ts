import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-admin-analytics',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">Analytics</h1>
        <p class="page-subtitle">Métricas, estatísticas e dados demográficos do sistema</p>
      </div>

      <div class="tabs mb-8">
        <button class="tab" [class.active]="tab === 'dashboard'" (click)="tab = 'dashboard'">📊 Dashboard</button>
        <button class="tab" [class.active]="tab === 'demographics'" (click)="tab = 'demographics'">👥 Demográficos</button>
      </div>

      <!-- Dashboard Tab -->
      <ng-container *ngIf="tab === 'dashboard'">
        <div class="grid grid-4 mb-8" *ngIf="dashboard; else loadingTpl">
          <div class="card stat-mini">
            <span class="stat-mini-label">Utilizadores</span>
            <span class="stat-mini-value">{{ dashboard.total_users }}</span>
            <span class="stat-mini-change">{{ dashboard.users_growth }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Viagens</span>
            <span class="stat-mini-value">{{ dashboard.total_travels }}</span>
            <span class="stat-mini-change">{{ dashboard.travels_growth }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">API Calls Hoje</span>
            <span class="stat-mini-value">{{ dashboard.api_calls_today || 0 }}</span>
          </div>
          <div class="card stat-mini">
            <span class="stat-mini-label">Uptime</span>
            <span class="stat-mini-value">{{ dashboard.api_uptime || '99.9%' }}</span>
          </div>
        </div>

        <div class="grid grid-2">
          <div class="card">
            <div class="card-header"><h3 class="card-title">📈 Crescimento de Utilizadores</h3></div>
            <div class="chart-container" *ngIf="growthData?.length; else noDataTpl">
              <div class="chart-bar" *ngFor="let g of growthData" [style.height.%]="g.percent" [title]="g.date + ': ' + g.count"></div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title">🏆 Destinos Mais Populares</h3></div>
            <div class="dest-list" *ngIf="destinations?.length; else noDataTpl">
              <div *ngFor="let d of destinations; let i = index" class="dest-item">
                <span class="dest-rank">{{ i + 1 }}</span>
                <span class="dest-name">{{ d.destination }}</span>
                <span class="dest-count">{{ d.total }} viagens</span>
              </div>
            </div>
          </div>
        </div>
      </ng-container>

      <!-- Demographics Tab -->
      <ng-container *ngIf="tab === 'demographics'">
        <div class="loading-overlay" *ngIf="!demo"><div class="spinner spinner-lg"></div></div>

        <ng-container *ngIf="demo">
          <!-- Age Groups -->
          <div class="card mb-8">
            <div class="card-header"><h3 class="card-title">🧑‍🤝‍🧑 Distribuição por Idade</h3></div>
            <div class="table-wrapper" *ngIf="demo.age_groups?.length; else noDataTpl">
              <table>
                <thead>
                  <tr><th>Faixa Etária</th><th>Utilizadores</th><th>Viagens</th><th>Total Gasto</th><th>Méd. por Viagem</th></tr>
                </thead>
                <tbody>
                  <tr *ngFor="let a of demo.age_groups">
                    <td class="font-bold">{{ a.age_group }}</td>
                    <td>{{ a.user_count }}</td>
                    <td>{{ a.travel_count }}</td>
                    <td>{{ a.total_spent | number:'1.0-0' }}</td>
                    <td class="text-muted">{{ a.avg_budget | number:'1.0-0' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Gender Stats -->
          <div class="grid grid-2 mb-8">
            <div class="card">
              <div class="card-header"><h3 class="card-title">👫 Distribuição por Género</h3></div>
              <div class="table-wrapper" *ngIf="demo.gender_stats?.length; else noDataTpl">
                <table>
                  <thead><tr><th>Género</th><th>Utilizadores</th><th>Viagens</th><th>Gasto Total</th></tr></thead>
                  <tbody>
                    <tr *ngFor="let g of demo.gender_stats">
                      <td class="font-bold">{{ genderLabel(g.gender) }}</td>
                      <td>{{ g.user_count }}</td>
                      <td>{{ g.travel_count }}</td>
                      <td>{{ g.total_spent | number:'1.0-0' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><h3 class="card-title">📅 Viagens por Ano</h3></div>
              <div class="table-wrapper" *ngIf="demo.yearly?.length; else noDataTpl">
                <table>
                  <thead><tr><th>Ano</th><th>Viagens</th><th>Viajantes</th><th>Gasto Total</th><th>Méd.</th></tr></thead>
                  <tbody>
                    <tr *ngFor="let y of demo.yearly">
                      <td class="font-bold">{{ y.year }}</td>
                      <td>{{ y.travel_count }}</td>
                      <td>{{ y.unique_travelers }}</td>
                      <td>{{ y.total_spent | number:'1.0-0' }}</td>
                      <td class="text-muted">{{ y.avg_budget | number:'1.0-0' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Age x Month -->
          <div class="card mb-8">
            <div class="card-header"><h3 class="card-title">📊 Idade vs Mês de Viagem</h3></div>
            <div class="table-wrapper" *ngIf="demo.age_month?.length; else noDataTpl">
              <table>
                <thead><tr><th>Faixa Etária</th><th>Mês</th><th>Viagens</th><th>Gasto Total</th></tr></thead>
                <tbody>
                  <tr *ngFor="let m of demo.age_month">
                    <td class="font-bold">{{ m.age_group }}</td>
                    <td>{{ m.month_name }}</td>
                    <td>{{ m.travel_count }}</td>
                    <td>{{ m.total_spent | number:'1.0-0' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Age x Destination -->
          <div class="card mb-8">
            <div class="card-header"><h3 class="card-title">🌍 Idade vs Destino</h3></div>
            <div class="table-wrapper" *ngIf="demo.age_destination?.length; else noDataTpl">
              <table>
                <thead><tr><th>Faixa Etária</th><th>Destino</th><th>País</th><th>Viagens</th><th>Gasto</th></tr></thead>
                <tbody>
                  <tr *ngFor="let d of demo.age_destination">
                    <td><span class="badge badge-info">{{ d.age_group }}</span></td>
                    <td class="font-bold">{{ d.destination }}</td>
                    <td>{{ d.country }}</td>
                    <td>{{ d.visit_count }}</td>
                    <td>{{ d.total_spent | number:'1.0-0' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Insights -->
          <div class="grid grid-2">
            <div class="card" *ngIf="demo.insights?.top_destinations_by_age">
              <div class="card-header"><h3 class="card-title">💡 Top Destinos por Idade</h3></div>
              <div *ngFor="let entry of insightsTopDest" class="insight-card">
                <h4 class="insight-title">{{ entry.age_group }}</h4>
                <div *ngFor="let d of entry.destinations" class="insight-row">
                  <span>{{ d.destination }}</span>
                  <span class="text-muted">{{ d.visit_count }}x · {{ d.total_spent | number:'1.0-0' }}</span>
                </div>
              </div>
            </div>

            <div class="card" *ngIf="demo.insights?.peak_month_by_age">
              <div class="card-header"><h3 class="card-title">📈 Pico de Viagens por Idade</h3></div>
              <div *ngFor="let entry of insightsPeak" class="insight-card">
                <h4 class="insight-title">{{ entry.age_group }}</h4>
                <p class="insight-desc">Mês de pico: <strong>{{ entry.month_name }}</strong> ({{ entry.travel_count }} viagens, {{ entry.total_spent | number:'1.0-0' }})</p>
              </div>
            </div>
          </div>
        </ng-container>
      </ng-container>
            </div>
          </div>
        </div>
      </ng-container>

      <!-- Demographics Tab -->
      <ng-container *ngIf="tab === 'demographics'">
        <div class="loading-overlay" *ngIf="!demo"><div class="spinner spinner-lg"></div></div>

        <ng-container *ngIf="demo">
          <!-- Age Groups -->
          <div class="card mb-8">
            <div class="card-header"><h3 class="card-title">🧑‍🤝‍🧑 Distribuição por Idade</h3></div>
            <div class="table-wrapper" *ngIf="demo.age_groups?.length; else noDataTpl">
              <table>
                <thead>
                  <tr><th>Faixa Etária</th><th>Utilizadores</th><th>Viagens</th><th>Total Gasto</th><th>Méd. por Viagem</th></tr>
                </thead>
                <tbody>
                  <tr *ngFor="let a of demo.age_groups">
                    <td class="font-bold">{{ a.age_group }}</td>
                    <td>{{ a.user_count }}</td>
                    <td>{{ a.travel_count }}</td>
                    <td>{{ a.total_spent | number:'1.0-0' }}</td>
                    <td class="text-muted">{{ a.avg_budget | number:'1.0-0' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Gender Stats -->
          <div class="grid grid-2 mb-8">
            <div class="card">
              <div class="card-header"><h3 class="card-title">👫 Distribuição por Género</h3></div>
              <div class="table-wrapper" *ngIf="demo.gender_stats?.length; else noDataTpl">
                <table>
                  <thead><tr><th>Género</th><th>Utilizadores</th><th>Viagens</th><th>Gasto Total</th></tr></thead>
                  <tbody>
                    <tr *ngFor="let g of demo.gender_stats">
                      <td class="font-bold">{{ genderLabel(g.gender) }}</td>
                      <td>{{ g.user_count }}</td>
                      <td>{{ g.travel_count }}</td>
                      <td>{{ g.total_spent | number:'1.0-0' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><h3 class="card-title">📅 Viagens por Ano</h3></div>
              <div class="table-wrapper" *ngIf="demo.yearly?.length; else noDataTpl">
                <table>
                  <thead><tr><th>Ano</th><th>Viagens</th><th>Viajantes</th><th>Gasto Total</th><th>Méd.</th></tr></thead>
                  <tbody>
                    <tr *ngFor="let y of demo.yearly">
                      <td class="font-bold">{{ y.year }}</td>
                      <td>{{ y.travel_count }}</td>
                      <td>{{ y.unique_travelers }}</td>
                      <td>{{ y.total_spent | number:'1.0-0' }}</td>
                      <td class="text-muted">{{ y.avg_budget | number:'1.0-0' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Age x Month -->
          <div class="card mb-8">
            <div class="card-header"><h3 class="card-title">📊 Idade vs Mês de Viagem</h3></div>
            <div class="table-wrapper" *ngIf="demo.age_month?.length; else noDataTpl">
              <table>
                <thead><tr><th>Faixa Etária</th><th>Mês</th><th>Viagens</th><th>Gasto Total</th></tr></thead>
                <tbody>
                  <tr *ngFor="let m of demo.age_month">
                    <td class="font-bold">{{ m.age_group }}</td>
                    <td>{{ m.month_name }}</td>
                    <td>{{ m.travel_count }}</td>
                    <td>{{ m.total_spent | number:'1.0-0' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Age x Destination -->
          <div class="card mb-8">
            <div class="card-header"><h3 class="card-title">🌍 Idade vs Destino</h3></div>
            <div class="table-wrapper" *ngIf="demo.age_destination?.length; else noDataTpl">
              <table>
                <thead><tr><th>Faixa Etária</th><th>Destino</th><th>País</th><th>Viagens</th><th>Gasto</th></tr></thead>
                <tbody>
                  <tr *ngFor="let d of demo.age_destination">
                    <td><span class="badge badge-info">{{ d.age_group }}</span></td>
                    <td class="font-bold">{{ d.destination }}</td>
                    <td>{{ d.country }}</td>
                    <td>{{ d.visit_count }}</td>
                    <td>{{ d.total_spent | number:'1.0-0' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Insights -->
          <div class="grid grid-2">
            <div class="card" *ngIf="demo.insights?.top_destinations_by_age">
              <div class="card-header"><h3 class="card-title">💡 Top Destinos por Idade</h3></div>
              <div *ngFor="let entry of insightsTopDest" class="insight-card">
                <h4 class="insight-title">{{ entry.age_group }}</h4>
                <div *ngFor="let d of entry.destinations" class="insight-row">
                  <span>{{ d.destination }}</span>
                  <span class="text-muted">{{ d.visit_count }}x · {{ d.total_spent | number:'1.0-0' }}</span>
                </div>
              </div>
            </div>

            <div class="card" *ngIf="demo.insights?.peak_month_by_age">
              <div class="card-header"><h3 class="card-title">📈 Pico de Viagens por Idade</h3></div>
              <div *ngFor="let entry of insightsPeak" class="insight-card">
                <h4 class="insight-title">{{ entry.age_group }}</h4>
                <p class="insight-desc">Mês de pico: <strong>{{ entry.month_name }}</strong> ({{ entry.travel_count }} viagens, {{ entry.total_spent | number:'1.0-0' }})</p>
              </div>
            </div>
          </div>
        </ng-container>
      </ng-container>
    </div>

    <ng-template #loadingTpl>
      <div class="loading-overlay"><div class="spinner spinner-lg"></div></div>
    </ng-template>
    <ng-template #noDataTpl>
      <div class="empty-state"><p class="text-muted">Sem dados disponíveis</p></div>
    </ng-template>
  `,
  styles: [`
    .tabs { display: flex; gap: 0.25rem; background: var(--gray-100); padding: 0.25rem; border-radius: var(--radius); width: fit-content; }
    [data-theme="dark"] .tabs { background: var(--gray-100); }
    .tab { padding: 0.5rem 1.25rem; border: none; background: transparent; border-radius: var(--radius); cursor: pointer; font-size: 0.875rem; font-weight: 500; color: var(--text-secondary); transition: all 0.15s; font-family: inherit; }
    .tab.active { background: var(--bg-card); color: var(--text); box-shadow: var(--shadow-sm); }
    .stat-mini { display: flex; flex-direction: column; gap: 0.25rem; }
    .stat-mini-label { font-size: 0.8125rem; color: var(--text-secondary); }
    .stat-mini-value { font-size: 1.5rem; font-weight: 700; }
    .stat-mini-change { font-size: 0.8125rem; color: var(--success); }
    .chart-container { display: flex; align-items: flex-end; gap: 0.25rem; height: 200px; padding-top: 1rem; }
    .chart-bar { flex: 1; background: var(--primary); border-radius: 4px 4px 0 0; min-width: 4px; transition: height 0.5s ease; }
    .dest-item { display: flex; align-items: center; gap: 1rem; padding: 0.625rem 0; }
    .dest-item + .dest-item { border-top: 1px solid var(--border); }
    .dest-rank { width: 1.75rem; height: 1.75rem; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8125rem; flex-shrink: 0; }
    .dest-name { flex: 1; font-weight: 500; }
    .dest-count { color: var(--text-secondary); font-size: 0.875rem; }
    .insight-card { padding: 0.75rem 0; }
    .insight-card + .insight-card { border-top: 1px solid var(--border); }
    .insight-title { font-size: 0.8125rem; font-weight: 600; color: var(--primary); margin-bottom: 0.5rem; }
    .insight-row { display: flex; justify-content: space-between; font-size: 0.8125rem; padding: 0.125rem 0; }
    .insight-desc { font-size: 0.8125rem; color: var(--text-secondary); }
  `]
})
export class AdminAnalyticsComponent implements OnInit {
  private auth = inject(AuthService);
  tab = 'dashboard';
  dashboard: any = null;
  growthData: any[] = [];
  destinations: any[] = [];
  demo: any = null;

  async ngOnInit(): Promise<void> {
    try {
      await Promise.all([this.loadDashboard(), this.loadDemographics()]);
    } catch {}
  }

  async loadDashboard(): Promise<void> {
    try {
      const [dashRes, growthRes, destRes] = await Promise.all([
        this.auth.getDashboardMetrics(),
        this.auth.getUserGrowth(30).catch(() => ({ success: false, data: [] })),
        this.auth.getTopDestinations().catch(() => ({ success: false, data: [] })),
      ]);
      if (dashRes.success) this.dashboard = dashRes.data;
      if (growthRes?.success && Array.isArray(growthRes.dates)) {
        const max = Math.max(...growthRes.counts.map((c: number) => c || 0), 1);
        this.growthData = growthRes.dates.map((date: string, i: number) => ({
          date, count: growthRes.counts[i] || 0, percent: ((growthRes.counts[i] || 0) / max) * 100,
        }));
      }
      if (destRes?.success && Array.isArray(destRes.data)) this.destinations = destRes.data;
    } catch {}
  }

  async loadDemographics(): Promise<void> {
    try {
      const res = await this.auth.getDemographicsAnalytics();
      if (res.success) this.demo = res;
    } catch {}
  }

  get insightsTopDest(): any[] {
    if (!this.demo?.insights?.top_destinations_by_age) return [];
    return Object.entries(this.demo.insights.top_destinations_by_age).map(([k, v]: any) => ({
      age_group: k,
      destinations: v.destinations || [],
    }));
  }

  get insightsPeak(): any[] {
    if (!this.demo?.insights?.peak_month_by_age) return [];
    return Object.entries(this.demo.insights.peak_month_by_age).map(([k, v]: any) => ({
      age_group: k,
      ...v,
    }));
  }

  genderLabel(g: string): string {
    const map: any = { male: 'Masculino', female: 'Feminino', other: 'Outro', nao_informado: 'Não informado' };
    return map[g] || g;
  }
}
