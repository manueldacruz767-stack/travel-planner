import { Component, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { NotificationService, SseNotification } from '../../core/services/notification.service';
import { Subscription } from 'rxjs';

interface Toast extends SseNotification {
  visible: boolean;
  dismissed: boolean;
}

@Component({
  selector: 'app-notification-toast',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="toast-container">
      <div *ngFor="let toast of toasts; trackBy: trackById"
           class="toast"
           [class.toast-visible]="toast.visible"
           [class.toast-dismissed]="toast.dismissed"
           [ngClass]="'toast-' + toast.type">
        <div class="toast-icon">
          <ng-container [ngSwitch]="toast.type">
            <span *ngSwitchCase="'success'">✓</span>
            <span *ngSwitchCase="'warning'">⚠</span>
            <span *ngSwitchCase="'error'">✗</span>
            <span *ngSwitchDefault>ℹ</span>
          </ng-container>
        </div>
        <div class="toast-content">
          <div class="toast-title">{{ toast.title }}</div>
          <div class="toast-message">{{ toast.message }}</div>
        </div>
        <button class="toast-close" (click)="dismiss(toast)">×</button>
      </div>
    </div>
  `,
  styles: [`
    .toast-container { position: fixed; top: 1rem; right: 1rem; z-index: 9999; display: flex; flex-direction: column; gap: 0.5rem; max-width: 24rem; }
    .toast { display: flex; align-items: flex-start; gap: 0.75rem; padding: 1rem; border-radius: 0.5rem; background: white; box-shadow: 0 4px 12px rgba(0,0,0,.15); transform: translateX(120%); transition: transform .3s ease, opacity .3s ease; opacity: 0; }
    .toast-visible { transform: translateX(0); opacity: 1; }
    .toast-dismissed { transform: translateX(120%); opacity: 0; }
    .toast-icon { flex-shrink: 0; width: 1.5rem; height: 1.5rem; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 0.75rem; font-weight: bold; }
    .toast-success .toast-icon { background: #d4edda; color: #155724; }
    .toast-warning .toast-icon { background: #fff3cd; color: #856404; }
    .toast-error .toast-icon { background: #f8d7da; color: #721c24; }
    .toast-info .toast-icon { background: #d1ecf1; color: #0c5460; }
    .toast-content { flex: 1; min-width: 0; }
    .toast-title { font-weight: 600; font-size: 0.875rem; margin-bottom: 0.25rem; }
    .toast-message { font-size: 0.8125rem; color: #666; }
    .toast-close { flex-shrink: 0; background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #999; padding: 0; line-height: 1; }
    .toast-close:hover { color: #333; }
  `]
})
export class NotificationToastComponent implements OnInit, OnDestroy {
  toasts: Toast[] = [];
  private sub: Subscription | null = null;
  private idCounter = 0;

  constructor(private notifService: NotificationService) {}

  ngOnInit(): void {
    this.notifService.connect();
    this.sub = this.notifService.onNotification().subscribe(n => this.show(n));
  }

  ngOnDestroy(): void {
    this.sub?.unsubscribe();
    this.notifService.disconnect();
  }

  trackById(_: number, t: Toast): number { return t.id; }

  private show(notif: SseNotification): void {
    const toast: Toast = { ...notif, visible: true, dismissed: false };
    this.toasts.push(toast);
    setTimeout(() => toast.visible = true, 10);
    setTimeout(() => this.dismiss(toast), 6000);
  }

  dismiss(toast: Toast): void {
    toast.dismissed = true;
    setTimeout(() => {
      this.toasts = this.toasts.filter(t => t !== toast);
    }, 300);
  }
}
