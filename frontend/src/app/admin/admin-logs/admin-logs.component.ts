import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-admin-logs',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">Logs de Auditoria</h1>
      </div>

      <div class="card">
        <div class="mb-4 flex items-center gap-4 flex-wrap">
          <div class="flex-1" style="min-width:200px;">
            <input class="form-control" [(ngModel)]="search" (ngModelChange)="loadLogs()" placeholder="🔍 Filtrar por ação...">
          </div>
        </div>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr><th>ID</th><th>Utilizador</th><th>Ação</th><th>IP</th><th>Data</th><th></th></tr>
            </thead>
            <tbody>
              <tr *ngFor="let l of logs; trackBy: trackById">
                <td>{{ l.id }}</td>
                <td>{{ l.user_name || l.user_id || '-' }}</td>
                <td><code class="log-action">{{ l.action }}</code></td>
                <td class="text-muted">{{ l.ip_address }}</td>
                <td class="text-muted">{{ l.created_at | date:'dd/MM/yyyy HH:mm' }}</td>
                <td><button class="btn btn-sm btn-ghost" (click)="viewDetail(l)">🔍</button></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="pagination" *ngIf="totalPages > 1">
          <button class="pagination-btn" [disabled]="page <= 1" (click)="goPage(page - 1)">«</button>
          <span class="pagination-info">Página {{ page }} de {{ totalPages }}</span>
          <button class="pagination-btn" [disabled]="page >= totalPages" (click)="goPage(page + 1)">»</button>
        </div>
      </div>
    </div>

    <div class="modal-backdrop" *ngIf="detailModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">Detalhes do Log #{{ detail?.id }}</h3>
          <button class="modal-close" (click)="detailModal = false">×</button>
        </div>
        <div class="modal-body" *ngIf="detail">
          <div class="detail-row"><strong>Ação:</strong> <code>{{ detail.action }}</code></div>
          <div class="detail-row"><strong>Utilizador ID:</strong> {{ detail.user_id }}</div>
          <div class="detail-row"><strong>IP:</strong> {{ detail.ip_address }}</div>
          <div class="detail-row"><strong>Data:</strong> {{ detail.created_at }}</div>
          <div class="detail-row" *ngIf="detail.details"><strong>Detalhes:</strong> <pre>{{ detail.details }}</pre></div>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .log-action { background: var(--gray-100); padding: 0.125rem 0.5rem; border-radius: 4px; font-size: 0.8125rem; }
    .detail-row { margin-bottom: 0.75rem; font-size: 0.875rem; }
    .detail-row pre { margin-top: 0.25rem; padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius); font-size: 0.8125rem; overflow-x: auto; }
  `]
})
export class AdminLogsComponent implements OnInit {
  private auth = inject(AuthService);
  logs: any[] = [];
  page = 1;
  totalPages = 1;
  search = '';
  detailModal = false;
  detail: any = null;

  ngOnInit(): void { this.loadLogs(); }

  async loadLogs(): Promise<void> {
    try {
      const filters: any = { page: String(this.page) };
      if (this.search) filters.action = this.search;
      const res = await this.auth.getLogs(this.page, this.search ? { action: this.search } : {});
      if (res.success) { this.logs = res.data || []; this.totalPages = res.last_page || 1; }
    } catch {}
  }

  trackById(_: number, l: any): number { return l.id; }
  goPage(p: number): void { this.page = p; this.loadLogs(); }

  async viewDetail(l: any): Promise<void> {
    this.detail = l;
    this.detailModal = true;
  }
}
