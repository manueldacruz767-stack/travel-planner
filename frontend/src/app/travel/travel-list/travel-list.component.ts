import { Component, OnInit, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-travel-list',
  standalone: true,
  imports: [RouterLink, FormsModule, CommonModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <div>
          <h1 class="page-title">As Minhas Viagens</h1>
          <p class="page-subtitle">Gerencie todas as suas viagens planeadas</p>
        </div>
        <a routerLink="/travels/new" class="btn btn-primary">➕ Nova Viagem</a>
      </div>

      <div class="card mb-4">
        <div class="flex items-center gap-4 flex-wrap">
          <div class="flex-1" style="min-width:200px;">
            <input class="form-control" [(ngModel)]="search" (ngModelChange)="filter()" placeholder="🔍 Pesquisar destino...">
          </div>
          <select class="form-control" [(ngModel)]="statusFilter" (ngModelChange)="filter()" style="width:auto;">
            <option value="">Todos os estados</option>
            <option value="planned">Planeado</option>
            <option value="confirmed">Confirmado</option>
            <option value="completed">Completado</option>
            <option value="cancelled">Cancelado</option>
          </select>
        </div>
      </div>

      <div class="loading-overlay" *ngIf="loading">
        <div class="spinner spinner-lg"></div>
      </div>

      <div class="empty-state" *ngIf="!loading && travels.length === 0">
        <div class="empty-state-icon">🌍</div>
        <h3 class="empty-state-title">Nenhuma viagem encontrada</h3>
        <p class="empty-state-text">Crie a sua primeira viagem e comece a planear!</p>
        <a routerLink="/travels/new" class="btn btn-primary mt-4">Criar Viagem</a>
      </div>

      <div class="grid grid-2" *ngIf="!loading && travels.length > 0">
        <div class="card travel-card" *ngFor="let t of travels; trackBy: trackById">
          <div class="travel-card-header">
            <h3 class="travel-card-title">{{ t.destination }}</h3>
            <span class="badge" [ngClass]="statusClass(t.status)">{{ t.status }}</span>
          </div>
          <div class="travel-card-meta">
            <span>📅 {{ t.start_date }} — {{ t.end_date }}</span>
            <span>💰 {{ t.budget }} {{ t.currency }}</span>
          </div>
          <div class="travel-card-actions">
            <a [routerLink]="['/travels', t.id]" class="btn btn-sm btn-primary">Ver</a>
            <a [routerLink]="['/travels', t.id, 'edit']" class="btn btn-sm btn-secondary">Editar</a>
            <button class="btn btn-sm btn-ghost" (click)="duplicate(t.id)">📋 Duplicar</button>
            <button class="btn btn-sm btn-ghost text-danger" (click)="deleteTravel(t.id)">🗑</button>
          </div>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .travel-card { display: flex; flex-direction: column; gap: 0.75rem; }
    .travel-card-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; }
    .travel-card-title { font-size: 1.125rem; font-weight: 600; }
    .travel-card-meta { display: flex; flex-wrap: wrap; gap: 1rem; font-size: 0.875rem; color: var(--text-secondary); }
    .travel-card-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; padding-top: 0.75rem; border-top: 1px solid var(--border); }
  `]
})
export class TravelListComponent implements OnInit {
  private auth = inject(AuthService);
  travels: any[] = [];
  loading = true;
  search = '';
  statusFilter = '';
  allTravels: any[] = [];

  async ngOnInit(): Promise<void> {
    try {
      const res = await this.auth.getTravels();
      if (res.success) {
        this.allTravels = res.data || res.travels || [];
        this.travels = [...this.allTravels];
      }
    } catch {} finally { this.loading = false; }
  }

  trackById(_: number, t: any): number { return t.id; }

  filter(): void {
    this.travels = this.allTravels.filter(t => {
      if (this.search && !t.destination.toLowerCase().includes(this.search.toLowerCase())) return false;
      if (this.statusFilter && t.status !== this.statusFilter) return false;
      return true;
    });
  }

  statusClass(s: string): string {
    const map: Record<string, string> = { planned: 'badge-primary', confirmed: 'badge-success', completed: 'badge-warning', cancelled: 'badge-danger' };
    return map[s] || 'badge-primary';
  }

  async duplicate(id: number): Promise<void> {
    try { await this.auth.duplicateTravel(id); window.location.reload(); } catch {}
  }

  async deleteTravel(id: number): Promise<void> {
    if (!confirm('Tem a certeza que deseja eliminar esta viagem?')) return;
    try { await this.auth.deleteTravel(id); this.travels = this.travels.filter(t => t.id !== id); } catch {}
  }
}
