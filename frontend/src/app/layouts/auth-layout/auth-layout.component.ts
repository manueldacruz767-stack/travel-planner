import { Component, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { ThemeService } from '../../core/services/theme.service';

@Component({
  selector: 'app-auth-layout',
  standalone: true,
  imports: [RouterOutlet],
  template: `
    <div class="auth-container">
      <div class="auth-bg">
        <div class="auth-bg-content">
          <div class="auth-bg-icon">✈</div>
          <h1 class="auth-bg-title">Travel Planner</h1>
          <p class="auth-bg-subtitle">Planeie a sua viagem perfeita</p>
          <div class="auth-bg-features">
            <span>🌤 Clima em tempo real</span>
            <span>🗺 Mapas interativos</span>
            <span>💰 Conversor de moedas</span>
            <span>📍 Lugares recomendados</span>
          </div>
        </div>
      </div>
      <div class="auth-main">
        <div class="auth-top">
          <button class="theme-toggle" (click)="theme.toggle()" [title]="theme.isDark() ? 'Modo claro' : 'Modo escuro'">
            {{ theme.isDark() ? '☀️' : '🌙' }}
          </button>
        </div>
        <div class="auth-content">
          <router-outlet></router-outlet>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .auth-container { display: flex; min-height: 100vh; }
    .auth-bg { flex: 1; background: linear-gradient(135deg, #1e40af, #3b82f6); display: flex; align-items: center; justify-content: center; padding: 2rem; position: relative; overflow: hidden; }
    .auth-bg::before { content: ''; position: absolute; width: 600px; height: 600px; border-radius: 50%; background: rgba(255,255,255,.05); top: -200px; right: -200px; }
    .auth-bg::after { content: ''; position: absolute; width: 400px; height: 400px; border-radius: 50%; background: rgba(255,255,255,.05); bottom: -100px; left: -100px; }
    .auth-bg-content { text-align: center; color: white; position: relative; z-index: 1; }
    .auth-bg-icon { font-size: 4rem; margin-bottom: 1rem; }
    .auth-bg-title { font-size: 2.5rem; font-weight: 700; margin-bottom: 0.5rem; }
    .auth-bg-subtitle { font-size: 1.125rem; opacity: 0.85; margin-bottom: 2rem; }
    .auth-bg-features { display: flex; flex-direction: column; gap: 0.75rem; }
    .auth-bg-features span { font-size: 1rem; opacity: 0.9; }

    .auth-main { flex: 1; display: flex; flex-direction: column; background: var(--bg); }
    .auth-top { display: flex; justify-content: flex-end; padding: 1rem 1.5rem; }
    .theme-toggle { background: none; border: 1px solid var(--border); border-radius: var(--radius); padding: 0.5rem 0.75rem; cursor: pointer; font-size: 1.125rem; }
    .auth-content { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem; }

    @media (max-width: 768px) {
      .auth-bg { display: none; }
    }
  `]
})
export class AuthLayoutComponent {
  theme = inject(ThemeService);
}
