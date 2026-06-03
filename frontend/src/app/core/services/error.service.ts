import { Injectable } from '@angular/core';
import { Router } from '@angular/router';
import { ToastService } from './toast.service';
import { TokenService } from './token.service';

@Injectable({ providedIn: 'root' })
export class ErrorService {
  constructor(
    private router: Router,
    private toast: ToastService,
    private token: TokenService
  ) {}

  handle(error: any): void {
    if (error.status === 401) {
      this.token.clearTokens();
      this.toast.error('Sessão expirada', 'Faça login novamente');
      this.router.navigate(['/auth/login']);
      return;
    }

    if (error.status === 403) {
      this.toast.error('Acesso negado', 'Não tem permissão para esta ação');
      return;
    }

    if (error.status === 404) {
      this.toast.warning('Não encontrado', 'O recurso solicitado não existe');
      return;
    }

    if (error.status === 422) {
      this.toast.warning('Dados inválidos', error.error || 'Verifique os campos');
      return;
    }

    if (error.status === 429) {
      this.toast.warning('Muitas requisições', 'Aguarde um momento e tente novamente');
      return;
    }

    this.toast.error('Erro no servidor', error.error || 'Ocorreu um erro inesperado');
  }
}
