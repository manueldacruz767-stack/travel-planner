import { Component, OnInit, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';
import { ToastService } from '../../core/services/toast.service';

@Component({
  selector: 'app-profile',
  standalone: true,
  imports: [FormsModule, CommonModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">O Meu Perfil</h1>
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div class="card-header"><h3 class="card-title">Informação Pessoal</h3></div>
          <div class="profile-info mb-6">
            <div class="profile-avatar">{{ (auth.currentUser?.name || 'U')[0] }}</div>
            <div>
              <div class="font-bold text-lg">{{ auth.currentUser?.name }}</div>
              <div class="text-muted">{{ auth.currentUser?.email }}</div>
              <span class="badge" [ngClass]="auth.currentUser?.role === 'admin' ? 'badge-warning' : 'badge-primary'">
                {{ auth.currentUser?.role }}
              </span>
            </div>
          </div>
          <form (ngSubmit)="updateProfile()">
            <div class="form-group">
              <label class="form-label">Nome</label>
              <input type="text" class="form-control" [(ngModel)]="profileForm.name" name="name" required>
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" [(ngModel)]="profileForm.email" name="email" required>
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Data de Nascimento</label>
                <input type="date" class="form-control" [(ngModel)]="profileForm.birth_date" name="birth_date">
              </div>
              <div class="form-group">
                <label class="form-label">Género</label>
                <select class="form-control" [(ngModel)]="profileForm.gender" name="gender">
                  <option value="">Prefiro não dizer</option>
                  <option value="male">Masculino</option>
                  <option value="female">Feminino</option>
                  <option value="other">Outro</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Nacionalidade</label>
              <select class="form-control" [(ngModel)]="profileForm.nationality" name="nationality">
                <option value="">Selecione...</option>
                <option *ngFor="let n of nationalities" [value]="n">{{ n }}</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary" [disabled]="profileLoading">
              <span class="spinner" *ngIf="profileLoading"></span> Guardar
            </button>
          </form>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">Alterar Palavra-passe</h3></div>
          <form (ngSubmit)="changePassword()">
            <div class="form-group">
              <label class="form-label">Palavra-passe Atual</label>
              <input type="password" class="form-control" [(ngModel)]="pwForm.current" name="current" required>
            </div>
            <div class="form-group">
              <label class="form-label">Nova Palavra-passe</label>
              <input type="password" class="form-control" [(ngModel)]="pwForm.newPass" name="newPass" required minlength="6">
            </div>
            <div class="form-group">
              <label class="form-label">Confirmar Nova Palavra-passe</label>
              <input type="password" class="form-control" [(ngModel)]="pwForm.confirm" name="confirm" required>
            </div>
            <button type="submit" class="btn btn-primary" [disabled]="pwLoading">
              <span class="spinner" *ngIf="pwLoading"></span> Alterar Palavra-passe
            </button>
          </form>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">Autenticação de Dois Fatores</h3></div>
          <p class="text-muted mb-4">Adicione uma camada extra de segurança à sua conta.</p>
          <button class="btn" [ngClass]="auth.currentUser?.totp_enabled ? 'btn-danger' : 'btn-primary'" (click)="toggle2FA()" [disabled]="faLoading">
            <span class="spinner" *ngIf="faLoading"></span>
            {{ auth.currentUser?.totp_enabled ? 'Desativar 2FA' : 'Ativar 2FA' }}
          </button>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .profile-info { display: flex; align-items: center; gap: 1rem; }
    .profile-avatar { width: 4rem; height: 4rem; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 700; flex-shrink: 0; }
    .text-lg { font-size: 1.125rem; }
    .mb-6 { margin-bottom: 1.5rem; }
  `]
})
export class ProfileComponent implements OnInit {
  auth = inject(AuthService);
  private toast = inject(ToastService);
  nationalities = ['Português', 'Brasileiro', 'Espanhol', 'Francês', 'Italiano', 'Alemão', 'Inglês', 'Americano', 'Canadiano', 'Argentino', 'Chileno', 'Colombiano', 'Mexicano', 'Japonês', 'Chinês', 'Indiano', 'Australiano', 'Sul-Africano', 'Angolano', 'Moçambicano', 'Cabo-verdiano', 'Guineense', 'Outro'];
  profileForm = { name: '', email: '', birth_date: '', gender: '', nationality: '' };
  profileLoading = false;
  pwForm = { current: '', newPass: '', confirm: '' };
  pwLoading = false;
  faLoading = false;

  ngOnInit(): void {
    this.auth.me().then(() => {
      const u = this.auth.currentUser;
      if (u) {
        this.profileForm.name = u.name || '';
        this.profileForm.email = u.email || '';
        this.profileForm.birth_date = u.birth_date || '';
        this.profileForm.gender = u.gender || '';
        this.profileForm.nationality = u.nationality || '';
      }
    }).catch(() => {});
  }

  async updateProfile(): Promise<void> {
    this.profileLoading = true;
    try {
      const res = await this.auth.updateProfile(this.profileForm);
      if (res.success) { this.toast.success('Perfil atualizado'); this.auth.me(); }
    } catch { this.toast.error('Erro ao atualizar perfil'); }
    finally { this.profileLoading = false; }
  }

  async changePassword(): Promise<void> {
    if (this.pwForm.newPass !== this.pwForm.confirm) { this.toast.error('Palavras-passe não coincidem'); return; }
    this.pwLoading = true;
    try {
      const res = await this.auth.changePassword(this.pwForm.current, this.pwForm.newPass);
      if (res.success) { this.toast.success('Palavra-passe alterada'); this.pwForm = { current: '', newPass: '', confirm: '' }; }
    } catch { this.toast.error('Erro ao alterar palavra-passe'); }
    finally { this.pwLoading = false; }
  }

  async toggle2FA(): Promise<void> {
    this.faLoading = true;
    try {
      const res = await this.auth.toggle2FA();
      if (res.success) {
        this.toast.success(res.totp_enabled ? '2FA ativado' : '2FA desativado');
        const user = this.auth.currentUser;
        if (user) { user.totp_enabled = res.totp_enabled; localStorage.setItem('auth_user', JSON.stringify(user)); }
      }
    } catch { this.toast.error('Erro ao alterar 2FA'); }
    finally { this.faLoading = false; }
  }
}
