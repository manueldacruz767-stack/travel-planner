import { Routes } from '@angular/router';

export const adminRoutes: Routes = [
  {
    path: 'users',
    loadComponent: () => import('./admin-users/admin-users.component').then(m => m.AdminUsersComponent),
  },
  {
    path: 'users/:id',
    loadComponent: () => import('./admin-user-detail/admin-user-detail.component').then(m => m.AdminUserDetailComponent),
  },
  {
    path: 'analytics',
    loadComponent: () => import('./admin-analytics/admin-analytics.component').then(m => m.AdminAnalyticsComponent),
  },
  {
    path: 'destinations',
    loadComponent: () => import('./admin-destination-search/admin-destination-search.component').then(m => m.AdminDestinationSearchComponent),
  },
  {
    path: 'logs',
    loadComponent: () => import('./admin-logs/admin-logs.component').then(m => m.AdminLogsComponent),
  },
  {
    path: 'notifications',
    loadComponent: () => import('./admin-notifications/admin-notifications.component').then(m => m.AdminNotificationsComponent),
  },
  {
    path: 'config',
    loadComponent: () => import('./admin-config/admin-config.component').then(m => m.AdminConfigComponent),
  },
  {
    path: '',
    redirectTo: 'users',
    pathMatch: 'full',
  },
];
