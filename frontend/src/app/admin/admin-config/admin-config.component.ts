import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';
import { ToastService } from '../../core/services/toast.service';

@Component({
  selector: 'app-admin-config',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">Configuração</h1>
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div class="card-header"><h3 class="card-title">⚙ Configurações do Sistema</h3></div>
          <div class="config-list" *ngIf="config">
            <div class="config-row" *ngFor="let item of configEntries">
              <span class="config-key">{{ item.key }}</span>
              <span class="config-value">{{ item.value }}</span>
            </div>
          </div>
          <div class="empty-state" *ngIf="!config">
            <p class="text-muted">A carregar configurações...</p>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">🔄 Manutenção</h3></div>
          <div class="flex flex-col gap-4">
            <button class="btn btn-secondary btn-lg w-full justify-center" (click)="clearCache()">
              🗑 Limpar Cache
            </button>
            <p class="text-muted text-center" style="font-size:0.8125rem;">
              Remove todos os ficheiros de cache do sistema. Útil após alterações de configuração.
            </p>
          </div>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .config-list { display: flex; flex-direction: column; }
    .config-row { display: flex; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--border); font-size: 0.875rem; }
    .config-row:last-child { border-bottom: none; }
    .config-key { color: var(--text-secondary); }
    .config-value { font-weight: 500; max-width: 60%; text-align: right; word-break: break-all; }
  `]
})
export class AdminConfigComponent implements OnInit {
  private auth = inject(AuthService);
  private toast = inject(ToastService);
  config: any = null;

  ngOnInit(): void { this.loadConfig(); }

  get configEntries(): { key: string; value: string }[] {
    if (!this.config) return [];
    return Object.entries(this.config).map(([k, v]) => ({
      key: k.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()),
      value: String(v),
    }));
  }

  async loadConfig(): Promise<void> {
    try { const res = await this.auth.getAdminConfig(); if (res.success) this.config = res.data || res; } catch {}
  }

  async clearCache(): Promise<void> {
    try { await this.auth.clearCache(); this.toast.success('Cache limpa com sucesso'); } catch {}
  }
}
