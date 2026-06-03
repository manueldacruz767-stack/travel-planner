import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../core/services/auth.service';
import { ToastService } from '../../core/services/toast.service';

@Component({
  selector: 'app-admin-notifications',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">Notificações</h1>
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div class="card-header"><h3 class="card-title">✉ Enviar Notificação</h3></div>
          <form (ngSubmit)="send()">
            <div class="form-group">
              <label class="form-label">Título</label>
              <input type="text" class="form-control" [(ngModel)]="form.title" name="title" required>
            </div>
            <div class="form-group">
              <label class="form-label">Mensagem</label>
              <textarea class="form-control" [(ngModel)]="form.message" name="message" required></textarea>
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Tipo</label>
                <select class="form-control" [(ngModel)]="form.type" name="type">
                  <option value="info">Info</option>
                  <option value="success">Sucesso</option>
                  <option value="warning">Aviso</option>
                  <option value="error">Erro</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Destinatários</label>
                <select class="form-control" [(ngModel)]="form.recipient_type" name="recipient_type">
                  <option value="all">Todos</option>
                  <option value="users">Utilizadores</option>
                  <option value="admins">Administradores</option>
                </select>
              </div>
            </div>
            <button type="submit" class="btn btn-primary" [disabled]="sending">
              <span class="spinner" *ngIf="sending"></span> Enviar
            </button>
          </form>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">📜 Histórico</h3></div>
          <div class="empty-state" *ngIf="history.length === 0">
            <p class="text-muted">Nenhuma notificação enviada</p>
          </div>
          <div *ngFor="let n of history" class="notif-item">
            <div class="notif-icon" [ngClass]="'notif-' + n.type">
              {{ n.type === 'error' ? '✗' : n.type === 'warning' ? '⚠' : n.type === 'success' ? '✓' : 'ℹ' }}
            </div>
            <div class="notif-info">
              <span class="font-bold">{{ n.title }}</span>
              <span class="text-muted">{{ n.message }}</span>
            </div>
            <span class="text-muted notif-date">{{ n.created_at | date:'dd/MM' }}</span>
          </div>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .notif-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.625rem 0; }
    .notif-item + .notif-item { border-top: 1px solid var(--border); }
    .notif-icon { width: 2rem; height: 2rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.875rem; flex-shrink: 0; }
    .notif-success { background: #dcfce7; color: #166534; }
    .notif-warning { background: #fef3c7; color: #92400e; }
    .notif-error { background: #fee2e2; color: #991b1b; }
    .notif-info { background: var(--primary-light); color: var(--primary); }
    .notif-info { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .notif-date { font-size: 0.8125rem; flex-shrink: 0; }
  `]
})
export class AdminNotificationsComponent implements OnInit {
  private auth = inject(AuthService);
  private toast = inject(ToastService);
  form = { title: '', message: '', type: 'info', recipient_type: 'all' };
  sending = false;
  history: any[] = [];

  ngOnInit(): void { this.loadHistory(); }

  async loadHistory(): Promise<void> {
    try { const res = await this.auth.getNotificationHistory(1); if (res.success) this.history = res.data || []; } catch {}
  }

  async send(): Promise<void> {
    if (!this.form.title || !this.form.message) { this.toast.warning('Preencha título e mensagem'); return; }
    this.sending = true;
    try {
      const res = await this.auth.sendNotification(this.form);
      if (res.success) { this.toast.success('Notificação enviada'); this.form = { title: '', message: '', type: 'info', recipient_type: 'all' }; this.loadHistory(); }
    } catch {} finally { this.sending = false; }
  }
}
