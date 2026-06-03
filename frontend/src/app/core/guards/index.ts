import { Injectable, inject } from '@angular/core';
import { Router, CanActivateFn, CanActivateChildFn } from '@angular/router';
import { TokenService } from '../services/token.service';

@Injectable({ providedIn: 'root' })
class AuthGuardService {
  constructor(private router: Router, private token: TokenService) {}

  canActivate(): boolean {
    if (this.token.isAuthenticated()) return true;
    this.router.navigate(['/auth/login']);
    return false;
  }

  canActivateChild(): boolean {
    return this.canActivate();
  }
}

@Injectable({ providedIn: 'root' })
class GuestGuardService {
  constructor(private router: Router, private token: TokenService) {}

  canActivate(): boolean {
    if (!this.token.isAuthenticated()) return true;
    this.router.navigate(['/dashboard']);
    return false;
  }
}

@Injectable({ providedIn: 'root' })
class AdminGuardService {
  constructor(private router: Router, private token: TokenService) {}

  canActivate(): boolean {
    if (!this.token.isAuthenticated()) {
      this.router.navigate(['/auth/login']);
      return false;
    }
    const user = this.token.getUser();
    if (user?.role === 'admin' || user?.role === 'moderator') return true;
    this.router.navigate(['/dashboard']);
    return false;
  }
}

export const AuthGuard: CanActivateFn = () => inject(AuthGuardService).canActivate();
export const AuthGuardChild: CanActivateChildFn = () => inject(AuthGuardService).canActivateChild();
export const GuestGuard: CanActivateFn = () => inject(GuestGuardService).canActivate();
export const AdminGuard: CanActivateFn = () => inject(AdminGuardService).canActivate();
