import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';
import { ToastService } from '../../core/services/toast.service';

@Component({
  selector: 'app-admin-users',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">Gerir Utilizadores</h1>
        <button class="btn btn-primary" (click)="openCreate()">➕ Adicionar</button>
      </div>

      <div class="card">
        <div class="mb-4 flex items-center gap-4 flex-wrap">
          <div class="flex-1" style="min-width:200px;">
            <input class="form-control" [(ngModel)]="search" (ngModelChange)="loadUsers()" placeholder="🔍 Pesquisar...">
          </div>
          <select class="form-control" [(ngModel)]="roleFilter" (ngModelChange)="loadUsers()" style="width:auto;">
            <option value="">Todos os roles</option>
            <option value="admin">Admin</option>
            <option value="moderator">Moderador</option>
            <option value="user">Utilizador</option>
          </select>
        </div>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>ID</th><th>Nome</th><th>Email</th><th>Role</th><th>Estado</th><th>Criado em</th><th>Ações</th>
              </tr>
            </thead>
            <tbody>
              <tr *ngFor="let u of users; trackBy: trackById">
                <td>{{ u.id }}</td>
                <td class="font-bold">{{ u.name }}</td>
                <td class="text-muted">{{ u.email }}</td>
                <td><span class="badge" [ngClass]="u.role === 'admin' ? 'badge-warning' : u.role === 'moderator' ? 'badge-primary' : 'badge-success'">{{ u.role }}</span></td>
                <td>
                  <span class="status-dot" [ngClass]="u.status === 'active' ? 'active' : (u.status === 'suspended' ? 'pending' : 'blocked')"></span>
                  {{ u.status === 'active' ? 'Ativo' : (u.status === 'suspended' ? 'Suspenso' : 'Bloqueado') }}
                </td>
                <td class="text-muted">{{ u.created_at | date:'dd/MM/yyyy' }}</td>
                <td>
                  <div class="flex gap-2">
                    <a class="btn btn-sm btn-ghost" [routerLink]="['/admin/users', u.id]">📊</a>
                    <button class="btn btn-sm btn-success" *ngIf="u.status !== 'active'" (click)="activate(u.id)">Ativar</button>
                    <button class="btn btn-sm btn-danger" *ngIf="u.status === 'active'" (click)="block(u.id)">Bloquear</button>
                    <button class="btn btn-sm btn-secondary" (click)="openSuspend(u)">Suspender</button>
                    <button class="btn btn-sm btn-secondary" (click)="resetPw(u.id)">Reset PW</button>
                    <button class="btn btn-sm btn-ghost text-danger" (click)="deleteUser(u.id)">🗑</button>
                  </div>
                </td>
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

    <div class="modal-backdrop" *ngIf="suspendModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">Suspender Utilizador</h3>
          <button class="modal-close" (click)="suspendModal = false">×</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Motivo</label>
            <textarea class="form-control" [(ngModel)]="suspendReason" placeholder="Indique o motivo da suspensão"></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Dias</label>
            <input type="number" class="form-control" [(ngModel)]="suspendDays" min="1" max="365">
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" (click)="suspendModal = false">Cancelar</button>
          <button class="btn btn-warning" (click)="confirmSuspend()">Suspender</button>
        </div>
      </div>
    </div>

    <div class="modal-backdrop" *ngIf="createModal">
      <div class="modal" style="max-width:450px;">
        <div class="modal-header">
          <h3 class="modal-title">Adicionar Utilizador</h3>
          <button class="modal-close" (click)="createModal = false">×</button>
        </div>
        <form (ngSubmit)="confirmCreate()">
          <div class="modal-body">
            <div class="form-group">
              <label class="form-label">Nome</label>
              <input type="text" class="form-control" [(ngModel)]="createForm.name" name="cname" required minlength="3">
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" [(ngModel)]="createForm.email" name="cemail" required email>
              <div class="form-hint" *ngIf="createEmailError" style="color:var(--danger);">{{ createEmailError }}</div>
            </div>
            <div class="form-group">
              <label class="form-label">Password</label>
              <input type="password" class="form-control" [(ngModel)]="createForm.password" name="cpassword" required minlength="6">
            </div>
            <div class="form-group">
              <label class="form-label">Role</label>
              <select class="form-control" [(ngModel)]="createForm.role" name="crole">
                <option value="user">Utilizador</option>
                <option value="moderator">Moderador</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" (click)="createModal = false">Cancelar</button>
            <button type="submit" class="btn btn-primary" [disabled]="creating">
              <span class="spinner" *ngIf="creating"></span> Criar
            </button>
          </div>
        </form>
      </div>
    </div>
  `
})
export class AdminUsersComponent implements OnInit {
  private auth = inject(AuthService);
  private toast = inject(ToastService);
  users: any[] = [];
  page = 1;
  totalPages = 1;
  search = '';
  roleFilter = '';
  suspendModal = false;
  suspendUserId = 0;
  suspendReason = '';
  suspendDays = 7;
  createModal = false;
  creating = false;
  createEmailError = '';
  createForm = { name: '', email: '', password: '', role: 'user' };

  ngOnInit(): void { this.loadUsers(); }

  async loadUsers(): Promise<void> {
    try {
      const filters: any = { page: String(this.page) };
      if (this.search) filters.search = this.search;
      if (this.roleFilter) filters.role = this.roleFilter;
      const res = await this.auth.getAdminUsers(this.page, { ...(this.search ? { search: this.search } : {}), ...(this.roleFilter ? { role: this.roleFilter } : {}) });
      if (res.success) { this.users = res.data || []; this.totalPages = res.last_page || 1; }
    } catch {}
  }

  trackById(_: number, u: any): number { return u.id; }
  goPage(p: number): void { this.page = p; this.loadUsers(); }

  openCreate(): void {
    this.createForm = { name: '', email: '', password: '', role: 'user' };
    this.createEmailError = '';
    this.createModal = true;
  }

  async confirmCreate(): Promise<void> {
    if (!this.createForm.name || !this.createForm.email || !this.createForm.password) {
      this.toast.warning('Preencha todos os campos');
      return;
    }
    this.creating = true;
    this.createEmailError = '';
    try {
      const res = await this.auth.createUser(this.createForm);
      if (res.success) {
        this.toast.success('Utilizador criado com sucesso');
        this.createModal = false;
        this.loadUsers();
      }
    } catch (err: any) {
      if (err?.error?.includes('Email') || err?.message?.includes('Email')) {
        this.createEmailError = 'Este email já está registado';
      } else {
        this.toast.error('Erro ao criar utilizador');
      }
    } finally { this.creating = false; }
  }

  async activate(id: number): Promise<void> {
    try { await this.auth.activateUser(id); this.toast.success('Utilizador ativado'); this.loadUsers(); } catch {}
  }

  async block(id: number): Promise<void> {
    try { await this.auth.blockUser(id); this.toast.success('Utilizador bloqueado'); this.loadUsers(); } catch {}
  }

  openSuspend(u: any): void { this.suspendUserId = u.id; this.suspendReason = ''; this.suspendDays = 7; this.suspendModal = true; }

  async confirmSuspend(): Promise<void> {
    try { await this.auth.suspendUser(this.suspendUserId, { reason: this.suspendReason, days: this.suspendDays }); this.toast.success('Utilizador suspenso'); this.suspendModal = false; this.loadUsers(); } catch {}
  }

  async resetPw(id: number): Promise<void> {
    if (!confirm('Redefinir palavra-passe deste utilizador?')) return;
    try {
      const res = await this.auth.resetUserPassword(id);
      if (res.success) this.toast.info('Nova palavra-passe', res.data?.temporary_password || 'Utilizador notificado');
    } catch {}
  }

  async deleteUser(id: number): Promise<void> {
    if (!confirm('Eliminar permanentemente este utilizador?')) return;
    try { await this.auth.deleteUser(id); this.toast.success('Utilizador eliminado'); this.loadUsers(); } catch {}
  }
}
