import { Injectable, NgZone, OnDestroy } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, Subject, Subscription } from 'rxjs';
import { ApiService } from './api.service';
import { AuthService } from './auth.service';

export interface SseNotification {
  id: number;
  title: string;
  message: string;
  type: 'info' | 'warning' | 'success' | 'error';
  recipient_type: string;
  created_at: string;
}

@Injectable({ providedIn: 'root' })
export class NotificationService implements OnDestroy {
  private eventSource: EventSource | null = null;
  private notificationSubject = new Subject<SseNotification>();
  private connectionSubject = new Subject<boolean>();
  private subscription: Subscription | null = null;
  private reconnectTimeout: any = null;
  private reconnectAttempts = 0;
  private readonly MAX_RECONNECT_ATTEMPTS = 10;
  private readonly BASE_RECONNECT_DELAY = 3000;

  constructor(
    private api: ApiService,
    private auth: AuthService,
    private zone: NgZone
  ) {}

  connect(): void {
    this.disconnect();

    const token = this.auth.getAccessToken();
    if (!token) return;

    const baseUrl = this.api['baseUrl'].replace('/api/v1', '');
    const sseUrl = `${baseUrl}/api/v1/notifications/stream?token=${encodeURIComponent(token)}`;

    this.zone.runOutsideAngular(() => {
      this.eventSource = new EventSource(sseUrl);

      this.eventSource.onopen = () => {
        this.reconnectAttempts = 0;
        this.connectionSubject.next(true);
      };

      this.eventSource.addEventListener('notification', (event: MessageEvent) => {
        try {
          const data: SseNotification = JSON.parse(event.data);
          this.zone.run(() => this.notificationSubject.next(data));
        } catch { }
      });

      this.eventSource.addEventListener('connected', (event: MessageEvent) => {
        this.connectionSubject.next(true);
      });

      this.eventSource.addEventListener('ping', () => {
        this.connectionSubject.next(true);
      });

      this.eventSource.onerror = () => {
        this.connectionSubject.next(false);
        this.eventSource?.close();
        this.scheduleReconnect();
      };
    });
  }

  disconnect(): void {
    if (this.reconnectTimeout) {
      clearTimeout(this.reconnectTimeout);
      this.reconnectTimeout = null;
    }
    this.eventSource?.close();
    this.eventSource = null;
  }

  private scheduleReconnect(): void {
    if (this.reconnectAttempts >= this.MAX_RECONNECT_ATTEMPTS) return;
    this.reconnectAttempts++;

    const delay = this.BASE_RECONNECT_DELAY * Math.pow(1.5, this.reconnectAttempts - 1);
    this.reconnectTimeout = setTimeout(() => this.connect(), delay);
  }

  onNotification(): Observable<SseNotification> {
    return this.notificationSubject.asObservable();
  }

  onConnectionChange(): Observable<boolean> {
    return this.connectionSubject.asObservable();
  }

  isConnected(): boolean {
    return this.eventSource?.readyState === EventSource.OPEN;
  }

  ngOnDestroy(): void {
    this.disconnect();
    this.notificationSubject.complete();
    this.connectionSubject.complete();
  }
}
