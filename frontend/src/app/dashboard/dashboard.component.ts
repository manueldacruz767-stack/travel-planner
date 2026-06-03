import { Component, OnInit, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { CommonModule } from '@angular/common';
import { AuthService } from '../core/services/auth.service';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [RouterLink, CommonModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <div>
          <h1 class="page-title">Dashboard</h1>
          <p class="page-subtitle">Bem-vindo de volta, {{ auth.currentUser?.name }}</p>
        </div>
        <a routerLink="/travels/new" class="btn btn-primary">➕ Nova Viagem</a>
      </div>

      <div class="grid mb-8" [ngClass]="auth.isAdmin ? 'grid-5' : 'grid-4'" *ngIf="stats">
        <div class="card stat-card">
          <div class="stat-icon stat-icon-blue">🌍</div>
          <div class="stat-info">
            <span class="stat-value">{{ stats.total_travels }}</span>
            <span class="stat-label">Total Viagens</span>
          </div>
        </div>
        <div class="card stat-card">
          <div class="stat-icon stat-icon-green">✈</div>
          <div class="stat-info">
            <span class="stat-value">{{ upcoming.length }}</span>
            <span class="stat-label">Próximas</span>
          </div>
        </div>
        <div class="card stat-card">
          <div class="stat-icon stat-icon-purple">📅</div>
          <div class="stat-info">
            <span class="stat-value">{{ stats.total_days || 0 }}</span>
            <span class="stat-label">Dias em Viagem</span>
          </div>
        </div>
        <div class="card stat-card" *ngIf="nextTrip">
          <div class="stat-icon stat-icon-orange">⏳</div>
          <div class="stat-info">
            <span class="stat-value">{{ nextTrip.countdown }}</span>
            <span class="stat-label" style="font-size:0.75rem;">dias até {{ nextTrip.destination }}</span>
          </div>
        </div>
        <div class="card stat-card" *ngIf="auth.isAdmin">
          <div class="stat-icon stat-icon-blue">👥</div>
          <div class="stat-info">
            <span class="stat-value">{{ stats.total_users || 0 }}</span>
            <span class="stat-label">Utilizadores</span>
          </div>
        </div>
      </div>

      <div class="grid mb-8" [ngClass]="auth.isAdmin ? 'grid-5' : 'grid-4'" *ngIf="!stats && loading">
        <div *ngFor="let _ of (auth.isAdmin ? [1,2,3,4,5] : [1,2,3,4])" class="card" style="height: 90px;"><div class="skeleton" style="height:100%"></div></div>
      </div>

      <div class="grid grid-3">
        <div class="card" *ngIf="upcoming.length">
          <div class="card-header">
            <h3 class="card-title">✈ Próximas Viagens</h3>
          </div>
          <a *ngFor="let t of upcoming" [routerLink]="['/travels', t.id]" class="upcoming-item">
            <div class="upcoming-left">
              <span class="upcoming-dest">{{ t.destination }}</span>
              <span class="upcoming-date">{{ t.start_date }} → {{ t.end_date }}</span>
            </div>
            <span class="upcoming-days">{{ daysUntil(t.start_date) }}d</span>
          </a>
        </div>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">🏆 Destinos Mais Frequentes</h3>
          </div>
          <div class="empty-state" *ngIf="!myDestinations?.length">
            <p class="text-muted">Ainda não tens destinos repetidos</p>
          </div>
          <div *ngFor="let d of myDestinations; let i = index" class="dest-item">
            <span class="dest-rank">{{ i + 1 }}</span>
            <div class="dest-info">
              <span class="font-bold">{{ d.destination }}</span>
              <span class="dest-meta">{{ d.visits }} viagens · {{ d.total_budget | number:'1.0-0' }} {{ d.currency || 'EUR' }}</span>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">⚡ Ações Rápidas</h3>
          </div>
          <div class="quick-actions">
            <a routerLink="/travels/new" class="quick-action">
              <span class="qa-icon">✈</span>
              <span>Nova Viagem</span>
            </a>
            <a routerLink="/travels" class="quick-action">
              <span class="qa-icon">🌍</span>
              <span>Ver Viagens</span>
            </a>
            <a routerLink="/profile" class="quick-action">
              <span class="qa-icon">👤</span>
              <span>Meu Perfil</span>
            </a>
            <a *ngIf="auth.isAdmin" routerLink="/admin/users" class="quick-action">
              <span class="qa-icon">👥</span>
              <span>Gerir Utilizadores</span>
            </a>
          </div>
        </div>
      </div>

      <div class="grid grid-2 mt-8">
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">📊 Estado das Minhas Viagens</h3>
          </div>
          <div class="empty-state" *ngIf="!myStatusBreakdown?.length">
            <p class="text-muted">Sem dados</p>
          </div>
          <div *ngFor="let s of myStatusBreakdown" class="status-row">
            <span class="badge" [ngClass]="statusBadge(s.status)">{{ s.status }}</span>
            <span>{{ s.count }} viagens</span>
            <span class="text-muted">{{ s.total_budget | number:'1.0-0' }}</span>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3 class="card-title">📅 Próximos 30 dias</h3>
          </div>
          <div class="empty-state" *ngIf="!monthUpcoming.length">
            <p class="text-muted">Nenhuma viagem planeada para este mês</p>
          </div>
          <div *ngFor="let t of monthUpcoming" class="activity-item">
            <span class="activity-dot dot-blue"></span>
            <div class="activity-info">
              <span class="activity-action">{{ t.destination }}</span>
              <span class="activity-time">{{ daysUntil(t.start_date) === 0 ? 'Hoje' : daysUntil(t.start_date) === 1 ? 'Amanhã' : 'em ' + daysUntil(t.start_date) + ' dias' }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="card mt-8" *ngIf="promotions.length">
        <div class="card-header">
          <h3 class="card-title">🔥 Promoções para os seus destinos</h3>
        </div>
        <div class="promo-grid">
          <div *ngFor="let p of promotions" class="promo-card">
            <div class="promo-header">
              <span class="promo-dest">{{ p.destination }}</span>
              <span class="promo-discount">{{ p.discount }}</span>
            </div>
            <h4 class="promo-title">{{ p.title }}</h4>
            <p class="promo-desc">{{ p.description }}</p>
            <div class="promo-footer">
              <span class="promo-provider">{{ p.provider }}</span>
              <span class="promo-valid">válido até {{ p.valid_until | date:'dd/MM' }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .stat-card { display: flex; align-items: center; gap: 1rem; position: relative; }
    .stat-icon { width: 3rem; height: 3rem; border-radius: var(--radius); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0; }
    .stat-icon-blue { background: var(--primary-light); }
    .stat-icon-green { background: #dcfce7; }
    .stat-icon-purple { background: #ede9fe; }
    .stat-icon-orange { background: #fef3c7; }
    .stat-info { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .stat-value { font-size: 1.5rem; font-weight: 700; line-height: 1.2; }
    .stat-label { font-size: 0.8125rem; color: var(--text-secondary); }
    [data-theme="dark"] .stat-icon-green { background: #052e16; }
    [data-theme="dark"] .stat-icon-purple { background: #2e1065; }
    [data-theme="dark"] .stat-icon-orange { background: #451a03; }

    .upcoming-item { display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; text-decoration: none; color: var(--text); cursor: pointer; }
    .upcoming-item + .upcoming-item { border-top: 1px solid var(--border); }
    .upcoming-item:hover { text-decoration: none; }
    .upcoming-left { display: flex; flex-direction: column; }
    .upcoming-dest { font-weight: 600; font-size: 0.9375rem; }
    .upcoming-date { font-size: 0.75rem; color: var(--text-secondary); }
    .upcoming-days { font-size: 1.25rem; font-weight: 700; color: var(--primary); }

    .dest-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; }
    .dest-item + .dest-item { border-top: 1px solid var(--border); }
    .dest-rank { width: 1.5rem; height: 1.5rem; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem; flex-shrink: 0; }
    .dest-info { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .dest-meta { font-size: 0.75rem; color: var(--text-secondary); }

    .status-row { display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0; font-size: 0.8125rem; }
    .status-row + .status-row { border-top: 1px solid var(--border); }
    .status-row > :last-child { margin-left: auto; }

    .activity-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; }
    .activity-item + .activity-item { border-top: 1px solid var(--border); }
    .activity-dot { width: 0.5rem; height: 0.5rem; border-radius: 50%; flex-shrink: 0; }
    .dot-blue { background: var(--primary); }
    .activity-info { flex: 1; display: flex; justify-content: space-between; }
    .activity-action { font-size: 0.875rem; }

    .quick-actions { display: grid; grid-template-columns: 1fr; gap: 0.5rem; }

    .mt-8 { margin-top: 2rem; }
    .promo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
    .promo-card { border: 1px solid var(--border); border-radius: var(--radius); padding: 1.25rem; transition: box-shadow 0.2s; }
    .promo-card:hover { box-shadow: var(--shadow-md); }
    .promo-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
    .promo-dest { font-weight: 700; font-size: 1.125rem; }
    .promo-discount { background: #fef3c7; color: #92400e; padding: 0.125rem 0.625rem; border-radius: 999px; font-size: 0.8125rem; font-weight: 600; }
    [data-theme="dark"] .promo-discount { background: #451a03; color: #fbbf24; }
    .promo-title { font-size: 0.9375rem; font-weight: 600; margin-bottom: 0.375rem; }
    .promo-desc { font-size: 0.8125rem; color: var(--text-secondary); line-height: 1.5; margin-bottom: 0.75rem; }
    .promo-footer { display: flex; justify-content: space-between; font-size: 0.75rem; color: var(--text-secondary); }
    .quick-action { display: flex; align-items: center; gap: 0.75rem; padding: 1rem; border: 1px solid var(--border); border-radius: var(--radius); text-decoration: none; color: var(--text); transition: all 0.15s; }
    .quick-action:hover { border-color: var(--primary); background: var(--primary-light); text-decoration: none; }
    .qa-icon { font-size: 1.25rem; }
  `]
})
export class DashboardComponent implements OnInit {
  auth = inject(AuthService);
  loading = true;
  stats: any = null;
  upcoming: any[] = [];
  myDestinations: any[] = [];
  myStatusBreakdown: any[] = [];
  promotions: any[] = [];

  get nextTrip(): any {
    if (!this.upcoming.length) return null;
    const t = this.upcoming[0];
    return { destination: t.destination, countdown: this.daysUntil(t.start_date) };
  }

  get monthUpcoming(): any[] {
    const now = new Date();
    const end = new Date(now.getTime() + 30 * 86400000);
    return this.upcoming.filter(t => {
      const d = new Date(t.start_date);
      return d >= now && d <= end;
    });
  }

  daysUntil(dateStr: string): number {
    const diff = new Date(dateStr).getTime() - Date.now();
    return Math.max(0, Math.ceil(diff / 86400000));
  }

  statusBadge(s: string): string {
    const map: Record<string, string> = { planned: 'badge-primary', confirmed: 'badge-success', completed: 'badge-warning', cancelled: 'badge-danger' };
    return map[s] || 'badge-secondary';
  }

  async ngOnInit(): Promise<void> {
    try {
      const [upcomingRes, destRes, promoRes] = await Promise.all([
        this.auth.getUpcomingTravels(),
        this.auth.getMyTopDestinations(),
        this.auth.getPromotions(),
      ]);
      if (upcomingRes.success) {
        this.upcoming = upcomingRes.upcoming || [];
        this.stats = { total_travels: 0, total_days: upcomingRes.total_days || 0 };
        if (this.auth.isAdmin) {
          const adminRes = await this.auth.getDashboardMetrics();
          if (adminRes.success) Object.assign(this.stats, adminRes.data);
        }
      }
      if (destRes.success) {
        this.myDestinations = destRes.destinations || [];
        this.myStatusBreakdown = destRes.status_breakdown || [];
        if (destRes.stats) this.stats.total_travels = destRes.stats.total_travels || 0;
      }
      if (promoRes.success) this.promotions = promoRes.promotions || [];
    } catch {} finally { this.loading = false; }
  }
}
