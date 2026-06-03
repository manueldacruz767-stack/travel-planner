import { Routes } from '@angular/router';

export const travelRoutes: Routes = [
  {
    path: '',
    loadComponent: () => import('./travel-list/travel-list.component').then(m => m.TravelListComponent),
  },
  {
    path: 'new',
    loadComponent: () => import('./travel-form/travel-form.component').then(m => m.TravelFormComponent),
  },
  {
    path: ':id',
    loadComponent: () => import('./travel-detail/travel-detail.component').then(m => m.TravelDetailComponent),
  },
  {
    path: ':id/edit',
    loadComponent: () => import('./travel-form/travel-form.component').then(m => m.TravelFormComponent),
  },
];
