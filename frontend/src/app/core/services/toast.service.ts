import { Injectable } from '@angular/core';
import { Subject } from 'rxjs';

export interface Toast {
  id: number;
  type: 'success' | 'error' | 'warning' | 'info';
  title: string;
  message: string;
  duration?: number;
}

@Injectable({ providedIn: 'root' })
export class ToastService {
  private toastSubject = new Subject<Toast>();
  toasts$ = this.toastSubject.asObservable();
  private counter = 0;

  success(title: string, message = ''): void {
    this.show({ type: 'success', title, message });
  }

  error(title: string, message = ''): void {
    this.show({ type: 'error', title, message });
  }

  warning(title: string, message = ''): void {
    this.show({ type: 'warning', title, message });
  }

  info(title: string, message = ''): void {
    this.show({ type: 'info', title, message });
  }

  private show(toast: Omit<Toast, 'id'>): void {
    this.toastSubject.next({ ...toast, id: ++this.counter });
  }
}
