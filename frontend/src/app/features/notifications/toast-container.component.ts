import { Component, OnInit, OnDestroy, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ToastService, Toast } from '../../core/services/toast.service';
import { Subscription } from 'rxjs';

@Component({
  selector: 'app-toast-container',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="toast-container">
      <div *ngFor="let t of toasts; trackBy: trackById"
           class="toast-item"
           [ngClass]="'toast-' + t.type"
           [class.toast-visible]="t.visible"
           [class.toast-exit]="t.exiting">
        <div class="toast-body">
          <div class="toast-title">{{ t.title }}</div>
          <div class="toast-msg" *ngIf="t.message">{{ t.message }}</div>
        </div>
        <button class="toast-close" (click)="dismiss(t)">×</button>
      </div>
    </div>
  `,
  styles: [`
    .toast-container { position: fixed; bottom: 1rem; right: 1rem; z-index: 9999; display: flex; flex-direction: column; gap: 0.5rem; max-width: 24rem; }
    .toast-item { display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.875rem 1rem; border-radius: var(--radius); background: var(--bg-card); border: 1px solid var(--border); box-shadow: var(--shadow-lg); transform: translateX(120%); opacity: 0; transition: all 0.3s ease; }
    .toast-visible { transform: translateX(0); opacity: 1; }
    .toast-exit { transform: translateX(120%); opacity: 0; }
    .toast-body { flex: 1; min-width: 0; }
    .toast-title { font-weight: 600; font-size: 0.875rem; }
    .toast-msg { font-size: 0.8125rem; color: var(--text-secondary); margin-top: 0.125rem; }
    .toast-close { background: none; border: none; font-size: 1.25rem; cursor: pointer; color: var(--text-secondary); padding: 0; line-height: 1; flex-shrink: 0; }
    .toast-success { border-left: 4px solid var(--success); }
    .toast-error { border-left: 4px solid var(--danger); }
    .toast-warning { border-left: 4px solid var(--warning); }
    .toast-info { border-left: 4px solid var(--primary); }
  `]
})
export class ToastContainerComponent implements OnInit, OnDestroy {
  private toastService = inject(ToastService);
  toasts: (Toast & { visible: boolean; exiting: boolean })[] = [];
  private sub?: Subscription;

  ngOnInit(): void {
    this.sub = this.toastService.toasts$.subscribe(t => {
      const toast = { ...t, visible: false, exiting: false };
      this.toasts.push(toast);
      setTimeout(() => toast.visible = true, 10);
      setTimeout(() => this.dismiss(toast), t.duration || 4000);
    });
  }

  ngOnDestroy(): void { this.sub?.unsubscribe(); }

  trackById(_: number, t: any): number { return t.id; }

  dismiss(toast: any): void {
    toast.exiting = true;
    setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== toast.id); }, 300);
  }
}
