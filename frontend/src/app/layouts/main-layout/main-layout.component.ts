import { Component, inject } from '@angular/core';
import { RouterOutlet, RouterLink, RouterLinkActive } from '@angular/router';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';
import { ThemeService } from '../../core/services/theme.service';
import { NotificationToastComponent } from '../../features/notifications/notification-toast.component';
import { ToastContainerComponent } from '../../features/notifications/toast-container.component';

@Component({
  selector: 'app-main-layout',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive, CommonModule, NotificationToastComponent, ToastContainerComponent],
  template: `
    <div class="layout" [class.sidebar-collapsed]="sidebarCollapsed">
      <aside class="sidebar">
        <div class="sidebar-header">
          <span class="sidebar-logo">✈</span>
          <span class="sidebar-brand" *ngIf="!sidebarCollapsed">Travel Planner</span>
          <button class="sidebar-toggle" (click)="toggleSidebar()">☰</button>
        </div>
        <nav class="sidebar-nav">
          <a routerLink="/dashboard" routerLinkActive="active" class="nav-item">
            <span class="nav-icon">📊</span>
            <span class="nav-label" *ngIf="!sidebarCollapsed">Dashboard</span>
          </a>
          <a routerLink="/travels" routerLinkActive="active" class="nav-item">
            <span class="nav-icon">🌍</span>
            <span class="nav-label" *ngIf="!sidebarCollapsed">Viagens</span>
          </a>
          <div class="nav-divider" *ngIf="!sidebarCollapsed"></div>
          <span class="nav-section" *ngIf="!sidebarCollapsed">Ferramentas</span>
          <a routerLink="/travels/new" routerLinkActive="active" class="nav-item">
            <span class="nav-icon">➕</span>
            <span class="nav-label" *ngIf="!sidebarCollapsed">Nova Viagem</span>
          </a>
          <a routerLink="/travels" [queryParams]="{search: ''}" class="nav-item">
            <span class="nav-icon">🔍</span>
            <span class="nav-label" *ngIf="!sidebarCollapsed">Pesquisar</span>
          </a>
          <div class="nav-divider" *ngIf="!sidebarCollapsed && auth.isAdmin"></div>
          <ng-container *ngIf="auth.isAdmin">
            <span class="nav-section" *ngIf="!sidebarCollapsed">Administração</span>
            <a routerLink="/admin/users" routerLinkActive="active" class="nav-item">
              <span class="nav-icon">👥</span>
              <span class="nav-label" *ngIf="!sidebarCollapsed">Utilizadores</span>
            </a>
            <a routerLink="/admin/analytics" routerLinkActive="active" class="nav-item">
              <span class="nav-icon">📈</span>
              <span class="nav-label" *ngIf="!sidebarCollapsed">Analytics</span>
            </a>
            <a routerLink="/admin/destinations" routerLinkActive="active" class="nav-item">
              <span class="nav-icon">🔍</span>
              <span class="nav-label" *ngIf="!sidebarCollapsed">Pesq. Destinos</span>
            </a>
            <a routerLink="/admin/logs" routerLinkActive="active" class="nav-item">
              <span class="nav-icon">📋</span>
              <span class="nav-label" *ngIf="!sidebarCollapsed">Logs</span>
            </a>
            <a routerLink="/admin/notifications" routerLinkActive="active" class="nav-item">
              <span class="nav-icon">🔔</span>
              <span class="nav-label" *ngIf="!sidebarCollapsed">Notificações</span>
            </a>
            <a routerLink="/admin/config" routerLinkActive="active" class="nav-item">
              <span class="nav-icon">⚙</span>
              <span class="nav-label" *ngIf="!sidebarCollapsed">Configuração</span>
            </a>
          </ng-container>
        </nav>
      </aside>

      <div class="main-area">
        <header class="header">
          <div class="header-left">
            <button class="btn btn-ghost btn-icon mobile-menu-btn" (click)="sidebarCollapsed = !sidebarCollapsed">☰</button>
            <span class="header-breadcrumb">Travel Planner</span>
          </div>
          <div class="header-right">
            <button class="btn btn-ghost btn-icon" (click)="theme.toggle()" [title]="theme.isDark() ? 'Modo claro' : 'Modo escuro'">
              {{ theme.isDark() ? '☀️' : '🌙' }}
            </button>
            <div class="user-menu" (click)="userMenuOpen = !userMenuOpen" (clickOutside)="userMenuOpen = false">
              <button class="btn btn-ghost user-btn">
                <span class="user-avatar">{{ (auth.currentUser?.name || 'U')[0] }}</span>
                <span class="user-name">{{ auth.currentUser?.name || 'Utilizador' }}</span>
              </button>
              <div class="user-dropdown" *ngIf="userMenuOpen">
                <div class="dropdown-header">{{ auth.currentUser?.email }}</div>
                <a routerLink="/profile" class="dropdown-item" (click)="userMenuOpen = false">👤 Perfil</a>
                <a routerLink="/profile/settings" class="dropdown-item" (click)="userMenuOpen = false">⚙ Definições</a>
                <div class="dropdown-divider"></div>
                <button class="dropdown-item text-danger" (click)="logout()">🚪 Sair</button>
              </div>
            </div>
          </div>
        </header>

        <main class="content">
          <router-outlet></router-outlet>
        </main>
      </div>
    </div>

    <app-notification-toast></app-notification-toast>
    <app-toast-container></app-toast-container>
  `,
  styles: [`
    .layout { display: flex; min-height: 100vh; }
    .sidebar {
      width: var(--sidebar-width); background: var(--bg-sidebar); color: white;
      display: flex; flex-direction: column; transition: width var(--transition);
      position: fixed; top: 0; left: 0; height: 100vh; z-index: 100;
    }
    .sidebar-collapsed .sidebar { width: 64px; }
    .sidebar-header { display: flex; align-items: center; gap: 0.75rem; padding: 1rem; height: var(--header-height); border-bottom: 1px solid rgba(255,255,255,.1); }
    .sidebar-logo { font-size: 1.5rem; }
    .sidebar-brand { font-weight: 700; font-size: 1.125rem; white-space: nowrap; }
    .sidebar-toggle { background: none; border: none; color: rgba(255,255,255,.6); cursor: pointer; font-size: 1.25rem; margin-left: auto; padding: 0.25rem; }
    .sidebar-toggle:hover { color: white; }
    .sidebar-nav { flex: 1; padding: 0.75rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.125rem; }
    .nav-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.625rem 0.75rem; border-radius: var(--radius); color: rgba(255,255,255,.7); text-decoration: none; font-size: 0.875rem; transition: all 0.15s; white-space: nowrap; }
    .nav-item:hover { background: rgba(255,255,255,.1); color: white; text-decoration: none; }
    .nav-item.active { background: var(--primary); color: white; }
    .nav-icon { font-size: 1.125rem; flex-shrink: 0; width: 1.5rem; text-align: center; }
    .nav-label { overflow: hidden; }
    .nav-divider { height: 1px; background: rgba(255,255,255,.1); margin: 0.5rem 0; }
    .nav-section { font-size: 0.6875rem; text-transform: uppercase; letter-spacing: 0.08em; color: rgba(255,255,255,.4); padding: 0.5rem 0.75rem 0.25rem; }

    .main-area { flex: 1; margin-left: var(--sidebar-width); transition: margin-left var(--transition); min-height: 100vh; display: flex; flex-direction: column; }
    .sidebar-collapsed .main-area { margin-left: 64px; }

    .header { height: var(--header-height); background: var(--bg-header); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 1.5rem; position: sticky; top: 0; z-index: 50; }
    .header-left { display: flex; align-items: center; gap: 1rem; }
    .mobile-menu-btn { display: none; }
    .header-breadcrumb { font-weight: 600; font-size: 0.875rem; color: var(--text-secondary); }
    .header-right { display: flex; align-items: center; gap: 0.5rem; }
    .user-menu { position: relative; }
    .user-btn { gap: 0.5rem; }
    .user-avatar { width: 2rem; height: 2rem; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.875rem; }
    .user-name { font-size: 0.875rem; font-weight: 500; }
    .user-dropdown { position: absolute; top: 100%; right: 0; margin-top: 0.5rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-lg); min-width: 200px; z-index: 200; }
    .dropdown-header { padding: 0.75rem 1rem; border-bottom: 1px solid var(--border); font-size: 0.8125rem; color: var(--text-secondary); }
    .dropdown-item { display: block; padding: 0.625rem 1rem; color: var(--text); text-decoration: none; font-size: 0.875rem; cursor: pointer; background: none; border: none; width: 100%; text-align: left; font-family: inherit; }
    .dropdown-item:hover { background: var(--gray-50); text-decoration: none; }
    [data-theme="dark"] .dropdown-item:hover { background: var(--gray-100); }
    .dropdown-divider { height: 1px; background: var(--border); margin: 0.25rem 0; }

    .content { flex: 1; padding: 1.5rem; }

    @media (max-width: 768px) {
      .sidebar { width: 64px; }
      .sidebar .nav-label, .sidebar .sidebar-brand, .sidebar .nav-section, .sidebar .nav-divider { display: none; }
      .main-area { margin-left: 64px; }
      .mobile-menu-btn { display: flex; }
      .user-name { display: none; }
      .sidebar-collapsed .sidebar { width: var(--sidebar-width); }
      .sidebar-collapsed .sidebar .nav-label, .sidebar-collapsed .sidebar .sidebar-brand, .sidebar-collapsed .sidebar .nav-section, .sidebar-collapsed .sidebar .nav-divider { display: block; }
      .sidebar-collapsed .main-area { margin-left: var(--sidebar-width); }
    }
  `]
})
export class MainLayoutComponent {
  auth = inject(AuthService);
  theme = inject(ThemeService);
  sidebarCollapsed = false;
  userMenuOpen = false;

  toggleSidebar(): void { this.sidebarCollapsed = !this.sidebarCollapsed; }
  logout(): void { this.auth.logout(); }
}
