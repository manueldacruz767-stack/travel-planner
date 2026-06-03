import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';

@Component({
  selector: 'app-not-found',
  standalone: true,
  imports: [RouterLink],
  template: `
    <div class="not-found fade-in">
      <div class="not-found-icon">404</div>
      <h1 class="not-found-title">Página não encontrada</h1>
      <p class="not-found-text">A página que procura não existe ou foi movida.</p>
      <a routerLink="/dashboard" class="btn btn-primary">Voltar ao Dashboard</a>
    </div>
  `,
  styles: [`
    .not-found { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 60vh; text-align: center; padding: 2rem; }
    .not-found-icon { font-size: 5rem; font-weight: 800; color: var(--primary); line-height: 1; opacity: 0.5; margin-bottom: 1rem; }
    .not-found-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem; }
    .not-found-text { color: var(--text-secondary); margin-bottom: 1.5rem; }
  `]
})
export class NotFoundComponent {}
