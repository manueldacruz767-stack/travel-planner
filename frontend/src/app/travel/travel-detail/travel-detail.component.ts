import { Component, OnInit, inject } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-travel-detail',
  standalone: true,
  imports: [RouterLink, CommonModule, FormsModule],
  template: `
    <div class="page fade-in" *ngIf="travel; else loadingTpl">
      <div class="page-header">
        <div>
          <h1 class="page-title">{{ travel.destination }}</h1>
          <p class="page-subtitle">{{ travel.country }} • {{ travel.start_date }} — {{ travel.end_date }}</p>
          <div class="flex gap-1 mt-1" *ngIf="travel.rating">
            <span *ngFor="let s of [1,2,3,4,5]" class="star-detail" [class.active]="s <= travel.rating">★</span>
            <span class="text-muted rating-text" *ngIf="travel.review"> • "{{ travel.review }}"</span>
          </div>
        </div>
        <div class="flex gap-2">
          <a [routerLink]="['/travels', travel.id, 'edit']" class="btn btn-secondary">✏ Editar</a>
          <button class="btn btn-danger" (click)="deleteTravel()">🗑 Eliminar</button>
        </div>
      </div>

      <div class="stats-bar">
        <div class="stat-mini">
          <span class="stat-mini-label">Orçamento</span>
          <span class="stat-mini-value">{{ travel.budget }} {{ travel.currency }}</span>
          <span class="stat-mini-label-sm" *ngIf="converted">≈ {{ converted.amount }} {{ converted.currency }}</span>
        </div>
        <div class="stat-mini">
          <span class="stat-mini-label">Estado</span>
          <span class="badge" [ngClass]="statusClass(travel.status)">{{ statusLabel(travel.status) }}</span>
        </div>
        <div class="stat-mini">
          <span class="stat-mini-label">Duração</span>
          <span class="stat-mini-value">{{ travelDays }} dias</span>
        </div>
        <div class="stat-mini">
          <span class="stat-mini-label">Custo/dia</span>
          <span class="stat-mini-value">{{ (travel.budget / travelDays) | number:'1.0-0' }} {{ travel.currency }}</span>
        </div>
      </div>

      <!-- Tabs -->
      <div class="tabs-bar">
        <button *ngFor="let tab of tabs" class="tab-btn" [class.active]="activeTab === tab.id" (click)="activeTab = tab.id">
          {{ tab.label }}
        </button>
      </div>

      <!-- Overview Tab -->
      <div *ngIf="activeTab === 'overview'">
        <div class="grid grid-2 mb-4" *ngIf="travel.reason || travel.companion">
          <div class="card" *ngIf="travel.reason">
            <div class="card-header"><h3 class="card-title">🎯 Motivo</h3></div>
            <p>{{ reasonLabel(travel.reason) }}</p>
          </div>
          <div class="card" *ngIf="travel.companion">
            <div class="card-header"><h3 class="card-title">👥 Acompanhante</h3></div>
            <p>{{ companionLabel(travel.companion) }}</p>
          </div>
        </div>

        <div class="grid grid-2 mb-4" *ngIf="weather || travel.highlights">
          <div class="card" *ngIf="weather">
            <div class="card-header"><h3 class="card-title">🌤 Clima Atual</h3></div>
            <div class="weather-display">
              <span class="weather-temp">{{ weather.temperature }}°C</span>
              <span class="weather-desc">{{ weather.description }}</span>
            </div>
            <div class="weather-details">
              <span>💧 {{ weather.humidity }}%</span>
              <span>💨 {{ weather.wind_speed }} m/s</span>
            </div>
          </div>
          <div class="card" *ngIf="travel.highlights">
            <div class="card-header"><h3 class="card-title">⭐ Destaques</h3></div>
            <p>{{ travel.highlights }}</p>
          </div>
        </div>

        <div class="card" *ngIf="travel.notes">
          <div class="card-header"><h3 class="card-title">📝 Notas</h3></div>
          <p>{{ travel.notes }}</p>
        </div>

        <div class="card mt-4">
          <div class="card-header">
            <h3 class="card-title">📍 Paragens ({{ (stops || []).length }})</h3>
          </div>
          <div class="empty-state" *ngIf="!stops?.length">
            <p class="text-muted">Nenhuma paragem adicionada</p>
          </div>
          <div *ngFor="let s of stops; let i = index" class="stop-item">
            <div class="stop-order">{{ i + 1 }}</div>
            <div class="stop-info">
              <span class="font-bold">{{ s.name }}</span>
              <span class="text-muted" *ngIf="s.address">{{ s.address }}</span>
            </div>
          </div>
        </div>

        <div class="card mt-4" *ngIf="travel.destination">
          <div class="card-header between">
            <h3 class="card-title">📍 Pontos de Interesse</h3>
            <button class="btn btn-sm btn-secondary" (click)="loadPOIs()" [disabled]="poiLoading">
              {{ poiLoading ? 'A carregar...' : '🔍 Explorar' }}
            </button>
          </div>
          <div class="empty-state" *ngIf="!pois.length && !poiLoading">
            <p class="text-muted">Clica em "Explorar" para ver pontos de interesse perto de {{ travel.destination }}</p>
          </div>
          <div class="poi-loading" *ngIf="poiLoading"><span class="spinner"></span> A procurar...</div>
          <div *ngFor="let p of pois" class="poi-item">
            <span class="poi-icon">{{ poiIcon(p.category) }}</span>
            <div class="poi-info">
              <span class="poi-name">{{ p.name }}</span>
              <span class="poi-type" *ngIf="p.category">{{ p.category }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Itinerary Tab -->
      <div *ngIf="activeTab === 'itinerary'">
        <div class="card">
          <div class="card-header between">
            <h3 class="card-title">📋 Itinerário Dia-a-Dia</h3>
            <button class="btn btn-sm btn-primary" (click)="showItineraryForm = !showItineraryForm">
              {{ showItineraryForm ? 'Cancelar' : '+ Adicionar' }}
            </button>
          </div>

          <div class="itinerary-form" *ngIf="showItineraryForm">
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Dia</label>
                <input type="number" class="form-control" [(ngModel)]="itForm.day_number" min="1" placeholder="1">
              </div>
              <div class="form-group">
                <label class="form-label">Data</label>
                <input type="date" class="form-control" [(ngModel)]="itForm.date">
              </div>
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Título</label>
                <input type="text" class="form-control" [(ngModel)]="itForm.title" placeholder="Ex: Visita ao museu">
              </div>
              <div class="form-group">
                <label class="form-label">Categoria</label>
                <select class="form-control" [(ngModel)]="itForm.category">
                  <option value="activity">Atividade</option>
                  <option value="sightseeing">Visita</option>
                  <option value="food">Comida</option>
                  <option value="transport">Transporte</option>
                  <option value="accommodation">Alojamento</option>
                  <option value="other">Outro</option>
                </select>
              </div>
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Início</label>
                <input type="time" class="form-control" [(ngModel)]="itForm.start_time">
              </div>
              <div class="form-group">
                <label class="form-label">Fim</label>
                <input type="time" class="form-control" [(ngModel)]="itForm.end_time">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Local</label>
              <input type="text" class="form-control" [(ngModel)]="itForm.location" placeholder="Onde?">
            </div>
            <div class="form-group">
              <label class="form-label">Descrição</label>
              <textarea class="form-control" [(ngModel)]="itForm.description" rows="2" placeholder="O que vais fazer?"></textarea>
            </div>
            <div class="form-group">
              <label class="form-label">Orçamento (€)</label>
              <input type="number" class="form-control" [(ngModel)]="itForm.budget" min="0">
            </div>
            <button class="btn btn-primary" (click)="saveItineraryItem()" [disabled]="!itForm.title">Guardar</button>
          </div>

          <div class="empty-state" *ngIf="!itinerary.length && !showItineraryForm">
            <p class="text-muted">Nenhum item no itinerário. Planifica o teu dia-a-dia!</p>
          </div>

          <div *ngFor="let day of itineraryDays" class="itinerary-day">
            <h4 class="day-title">Dia {{ day.day_number }} <span class="text-muted" *ngIf="day.date">— {{ day.date }}</span></h4>
            <div *ngFor="let item of day.items" class="itinerary-item" [ngClass]="'cat-' + item.category">
              <div class="item-time" *ngIf="item.start_time">{{ item.start_time }}{{ item.end_time ? '—' + item.end_time : '' }}</div>
              <div class="item-content">
                <span class="item-title">{{ item.title }}</span>
                <span class="item-desc" *ngIf="item.description">{{ item.description }}</span>
                <span class="item-location" *ngIf="item.location">📍 {{ item.location }}</span>
              </div>
              <div class="item-actions">
                <span class="item-budget" *ngIf="item.budget">€{{ item.budget }}</span>
                <button class="btn-icon" (click)="deleteItineraryItem(item.id)" title="Eliminar">✕</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Expenses Tab -->
      <div *ngIf="activeTab === 'expenses'">
        <div class="card">
          <div class="card-header between">
            <h3 class="card-title">💰 Despesas</h3>
            <button class="btn btn-sm btn-primary" (click)="showExpenseForm = !showExpenseForm">
              {{ showExpenseForm ? 'Cancelar' : '+ Nova Despesa' }}
            </button>
          </div>

          <div class="expense-summary" *ngIf="expenseSummary">
            <div class="summary-item">
              <span class="summary-label">Total</span>
              <span class="summary-value">€{{ expenseSummary.total | number:'1.0-0' }}</span>
            </div>
            <div class="summary-item">
              <span class="summary-label">Restante</span>
              <span class="summary-value" [class.negative]="expenseRemaining < 0">€{{ expenseRemaining | number:'1.0-0' }}</span>
            </div>
            <div class="summary-item">
              <span class="summary-label">Orçamento</span>
              <span class="summary-value">{{ travel.budget }} {{ travel.currency }}</span>
            </div>
          </div>

          <div class="expense-form" *ngIf="showExpenseForm">
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Categoria</label>
                <select class="form-control" [(ngModel)]="expForm.category">
                  <option value="flight">✈ Voo</option>
                  <option value="accommodation">🏨 Alojamento</option>
                  <option value="food">🍽 Comida</option>
                  <option value="transport">🚗 Transporte</option>
                  <option value="activities">🎯 Atividades</option>
                  <option value="shopping">🛍 Compras</option>
                  <option value="insurance">🛡 Seguro</option>
                  <option value="visa">📄 Visto</option>
                  <option value="other">📦 Outro</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Valor (€)</label>
                <input type="number" class="form-control" [(ngModel)]="expForm.amount" min="0" step="0.01">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Descrição</label>
              <input type="text" class="form-control" [(ngModel)]="expForm.description" placeholder="Ex: Hotel XYZ">
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Data</label>
                <input type="date" class="form-control" [(ngModel)]="expForm.date">
              </div>
              <div class="form-group">
                <label class="form-check">
                  <input type="checkbox" [(ngModel)]="expForm.paid"> Pago
                </label>
              </div>
            </div>
            <button class="btn btn-primary" (click)="saveExpense()" [disabled]="!expForm.description || !expForm.amount">Guardar</button>
          </div>

          <div class="empty-state" *ngIf="!expenses.length && !showExpenseForm">
            <p class="text-muted">Nenhuma despesa registada</p>
          </div>

          <div class="expense-category" *ngFor="let cat of expenseCategories">
            <h4 class="cat-title">{{ cat.label }} <span class="cat-total">€{{ cat.total | number:'1.0-0' }}</span></h4>
            <div *ngFor="let e of cat.items" class="expense-row">
              <div class="expense-info">
                <span>{{ e.description }}</span>
                <span class="text-muted" *ngIf="e.date">{{ e.date }}</span>
              </div>
              <div class="expense-actions">
                <span class="expense-amount">€{{ e.amount | number:'1.0-0' }}</span>
                <span class="badge badge-sm" [class.badge-success]="e.paid" [class.badge-secondary]="!e.paid">{{ e.paid ? 'Pago' : 'Pendente' }}</span>
                <button class="btn-icon" (click)="deleteExpense(e.id)" title="Eliminar">✕</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Photos Tab -->
      <div *ngIf="activeTab === 'photos'">
        <div class="card">
          <div class="card-header between">
            <h3 class="card-title">📸 Fotos</h3>
            <button class="btn btn-sm btn-primary" (click)="showPhotoForm = !showPhotoForm">
              {{ showPhotoForm ? 'Cancelar' : '+ Adicionar' }}
            </button>
          </div>

          <div class="photo-form" *ngIf="showPhotoForm">
            <div class="form-group">
              <label class="form-label">URL da Imagem</label>
              <input type="text" class="form-control" [(ngModel)]="photoForm.url" placeholder="https://...">
            </div>
            <div class="form-group">
              <label class="form-label">Legenda</label>
              <input type="text" class="form-control" [(ngModel)]="photoForm.caption" placeholder="Descrição da foto">
            </div>
            <button class="btn btn-primary" (click)="savePhoto()" [disabled]="!photoForm.url">Guardar</button>
          </div>

          <div class="empty-state" *ngIf="!photos.length && !showPhotoForm">
            <p class="text-muted">Nenhuma foto adicionada. Regista as memórias!</p>
          </div>

          <div class="photo-grid" *ngIf="photos.length">
            <div *ngFor="let p of photos" class="photo-card">
              <img [src]="p.url" [alt]="p.caption" class="photo-img" (error)="p.url='https://placehold.co/400x300/eee/999?text=Sem+Imagem'">
              <div class="photo-footer">
                <span class="photo-caption">{{ p.caption || 'Sem legenda' }}</span>
                <button class="btn-icon" (click)="deletePhoto(p.id)">✕</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <ng-template #loadingTpl>
      <div class="loading-overlay"><div class="spinner spinner-lg"></div></div>
    </ng-template>
  `,
  styles: [`
    .star-detail { color: var(--gray-200); font-size: 1.25rem; }
    .star-detail.active { color: #f59e0b; }
    .rating-text { font-size: 0.875rem; font-style: italic; }
    .stats-bar { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
    @media (max-width: 768px) { .stats-bar { grid-template-columns: repeat(2, 1fr); } }
    .stat-mini { display: flex; flex-direction: column; gap: 0.15rem; padding: 1rem; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); }
    .stat-mini-label { font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px; }
    .stat-mini-label-sm { font-size: 0.75rem; color: var(--text-secondary); }
    .stat-mini-value { font-size: 1.25rem; font-weight: 700; }
    .tabs-bar { display: flex; gap: 0.25rem; background: var(--gray-100); padding: 0.25rem; border-radius: var(--radius); margin-bottom: 1.5rem; width: fit-content; }
    [data-theme="dark"] .tabs-bar { background: var(--gray-100); }
    .tab-btn { padding: 0.5rem 1.25rem; border: none; background: transparent; border-radius: var(--radius); cursor: pointer; font-size: 0.875rem; font-weight: 500; color: var(--text-secondary); transition: all 0.15s; }
    .tab-btn.active { background: var(--surface); color: var(--text); box-shadow: var(--shadow-sm); }
    .tab-btn:hover:not(.active) { color: var(--text); }
    .weather-display { display: flex; align-items: baseline; gap: 0.75rem; margin-bottom: 0.5rem; }
    .weather-temp { font-size: 2rem; font-weight: 700; }
    .weather-desc { color: var(--text-secondary); text-transform: capitalize; }
    .weather-details { display: flex; gap: 1rem; font-size: 0.875rem; color: var(--text-secondary); }
    .stop-item { display: flex; align-items: center; gap: 1rem; padding: 0.75rem 0; }
    .stop-item + .stop-item { border-top: 1px solid var(--border); }
    .stop-order { width: 2rem; height: 2rem; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.875rem; flex-shrink: 0; }
    .stop-info { display: flex; flex-direction: column; }
    .between { display: flex; align-items: center; justify-content: space-between; }
    .btn-sm { padding: 0.375rem 0.75rem; font-size: 0.8125rem; }
    .btn-icon { width: 1.75rem; height: 1.75rem; border: none; background: transparent; border-radius: 50%; cursor: pointer; font-size: 0.75rem; color: var(--text-secondary); display: flex; align-items: center; justify-content: center; }
    .btn-icon:hover { background: var(--gray-100); color: var(--danger); }
    .form-check { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer; margin-top: 1.5rem; }

    /* Itinerary */
    .itinerary-form, .expense-form, .photo-form { background: var(--gray-50); border-radius: var(--radius); padding: 1rem; margin-bottom: 1rem; }
    [data-theme="dark"] .itinerary-form, [data-theme="dark"] .expense-form, [data-theme="dark"] .photo-form { background: var(--gray-100); }
    .itinerary-day { margin-bottom: 1rem; }
    .day-title { font-size: 1rem; font-weight: 600; margin-bottom: 0.5rem; padding: 0.5rem 0; border-bottom: 1px solid var(--border); }
    .itinerary-item { display: flex; align-items: flex-start; gap: 1rem; padding: 0.625rem 0; }
    .itinerary-item + .itinerary-item { border-top: 1px solid var(--border); }
    .item-time { min-width: 80px; font-size: 0.8125rem; font-weight: 600; color: var(--primary); }
    .item-content { flex: 1; display: flex; flex-direction: column; }
    .item-title { font-weight: 600; font-size: 0.9375rem; }
    .item-desc { font-size: 0.8125rem; color: var(--text-secondary); }
    .item-location { font-size: 0.8125rem; color: var(--text-secondary); }
    .item-actions { display: flex; align-items: center; gap: 0.5rem; }
    .item-budget { font-size: 0.8125rem; font-weight: 600; color: var(--success); }
    .cat-sightseeing { border-left: 3px solid #8b5cf6; padding-left: 0.75rem; }
    .cat-food { border-left: 3px solid #f59e0b; padding-left: 0.75rem; }
    .cat-transport { border-left: 3px solid #3b82f6; padding-left: 0.75rem; }
    .cat-accommodation { border-left: 3px solid #10b981; padding-left: 0.75rem; }
    .cat-activity { border-left: 3px solid #ec4899; padding-left: 0.75rem; }

    /* Expenses */
    .expense-summary { display: flex; gap: 2rem; padding: 1rem 0; margin-bottom: 1rem; }
    .summary-item { display: flex; flex-direction: column; }
    .summary-label { font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px; }
    .summary-value { font-size: 1.5rem; font-weight: 700; }
    .summary-value.negative { color: var(--danger); }
    .expense-category { margin-bottom: 1rem; }
    .cat-title { font-size: 0.9375rem; font-weight: 600; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem; }
    .cat-total { font-size: 0.8125rem; font-weight: 400; color: var(--text-secondary); }
    .expense-row { display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0; }
    .expense-row + .expense-row { border-top: 1px solid var(--border); }
    .expense-info { display: flex; flex-direction: column; }
    .expense-info .text-muted { font-size: 0.75rem; }
    .expense-actions { display: flex; align-items: center; gap: 0.5rem; }
    .expense-amount { font-weight: 600; font-size: 0.9375rem; }
    .badge-sm { font-size: 0.6875rem; padding: 0.125rem 0.375rem; }

    /* Photos */
    .photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1rem; }
    .photo-card { border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; }
    .photo-img { width: 100%; height: 200px; object-fit: cover; display: block; }
    .photo-footer { display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0.75rem; font-size: 0.8125rem; }
    .photo-caption { color: var(--text-secondary); }
    .poi-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; }
    .poi-item + .poi-item { border-top: 1px solid var(--border); }
    .poi-icon { font-size: 1.25rem; width: 2rem; text-align: center; }
    .poi-info { display: flex; flex-direction: column; }
    .poi-name { font-weight: 500; font-size: 0.9375rem; }
    .poi-type { font-size: 0.75rem; color: var(--text-secondary); text-transform: capitalize; }
    .poi-loading { display: flex; align-items: center; gap: 0.5rem; padding: 1rem; color: var(--text-secondary); font-size: 0.875rem; }
  `]
})
export class TravelDetailComponent implements OnInit {
  private auth = inject(AuthService);
  private route = inject(ActivatedRoute);
  travel: any = null;
  stops: any[] = [];
  weather: any = null;
  converted: any = null;

  tabs = [
    { id: 'overview', label: '📋 Resumo' },
    { id: 'itinerary', label: '📅 Itinerário' },
    { id: 'expenses', label: '💰 Despesas' },
    { id: 'photos', label: '📸 Fotos' },
  ];
  activeTab = 'overview';

  // Itinerary
  itinerary: any[] = [];
  showItineraryForm = false;
  itForm: any = { day_number: 1, date: '', title: '', description: '', location: '', category: 'activity', budget: 0, start_time: '', end_time: '' };

  get itineraryDays(): any[] {
    const days: any[] = [];
    const map = new Map<number, any>();
    for (const item of this.itinerary) {
      if (!map.has(item.day_number)) {
        map.set(item.day_number, { day_number: item.day_number, date: item.date, items: [] });
      }
      map.get(item.day_number).items.push(item);
    }
    for (const [k, v] of map) days.push(v);
    days.sort((a, b) => a.day_number - b.day_number);
    return days;
  }

  // Expenses
  expenses: any[] = [];
  expenseSummary: any = null;
  expenseRemaining = 0;
  showExpenseForm = false;
  expForm: any = { category: 'other', description: '', amount: 0, date: '', paid: false };

  get expenseCategories(): any[] {
    const map = new Map<string, any[]>();
    for (const e of this.expenses) {
      if (!map.has(e.category)) map.set(e.category, []);
      map.get(e.category)!.push(e);
    }
    const cats: any[] = [];
    const labels: Record<string, string> = { flight: '✈ Voos', accommodation: '🏨 Alojamento', food: '🍽 Comida', transport: '🚗 Transporte', activities: '🎯 Atividades', shopping: '🛍 Compras', insurance: '🛡 Seguro', visa: '📄 Visto', other: '📦 Outros' };
    for (const [cat, items] of map) {
      const total = items.reduce((s: number, i: any) => s + Number(i.amount), 0);
      cats.push({ key: cat, label: labels[cat] || cat, items, total });
    }
    return cats;
  }

  // POIs
  pois: any[] = [];
  poiLoading = false;

  async loadPOIs(): Promise<void> {
    if (!this.travel?.destination || this.poiLoading) return;
    this.poiLoading = true;
    try {
      const res = await this.auth.searchPlaces(this.travel.destination);
      if (res.success) this.pois = res.places || [];
    } catch {} finally { this.poiLoading = false; }
  }

  poiIcon(cat: string): string {
    const map: Record<string, string> = { museum: '🏛', park: '🌳', restaurant: '🍽', cafe: '☕', bar: '🍺', hotel: '🏨', shop: '🛍', church: '⛪', monument: '🗿', beach: '🏖', airport: '✈', station: '🚉', default: '📍' };
    return map[cat?.toLowerCase()] || map.default;
  }

  // Photos
  photos: any[] = [];
  showPhotoForm = false;
  photoForm: any = { url: '', caption: '' };

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.loadTravel(id);
    this.loadItinerary(id);
    this.loadExpenses(id);
    this.loadPhotos(id);
  }

  async loadTravel(id: number): Promise<void> {
    try {
      const res = await this.auth.getTravel(id);
      if (res.success) {
        const d = res.data || res;
        this.travel = d.travel || d;
        this.stops = d.stops || this.travel.stops || [];
        this.weather = d.weather || null;
        this.converted = d.budget_converted || null;
        if (this.travel.destination && !this.weather) this.loadWeather(this.travel.destination);
      }
    } catch {}
  }

  async loadWeather(city: string): Promise<void> {
    try { const res = await this.auth.getWeather(city); if (res.success) this.weather = res.data; } catch {}
  }

  async loadItinerary(id: number): Promise<void> {
    try { const res = await this.auth.getItinerary(id); if (res.success) this.itinerary = res.itinerary || []; } catch {}
  }

  async loadExpenses(id: number): Promise<void> {
    try {
      const res = await this.auth.getExpenses(id);
      if (res.success) {
        this.expenses = res.expenses || [];
        this.expenseSummary = res.summary || null;
        this.expenseRemaining = res.remaining ?? 0;
      }
    } catch {}
  }

  async loadPhotos(id: number): Promise<void> {
    try { const res = await this.auth.getPhotos(id); if (res.success) this.photos = res.photos || []; } catch {}
  }

  get travelDays(): number {
    if (!this.travel) return 0;
    const s = new Date(this.travel.start_date);
    const e = new Date(this.travel.end_date);
    return Math.max(1, Math.ceil((e.getTime() - s.getTime()) / 86400000));
  }

  statusClass(s: string): string {
    const map: Record<string, string> = { planned: 'badge-primary', confirmed: 'badge-success', completed: 'badge-warning', cancelled: 'badge-danger' };
    return map[s] || 'badge-primary';
  }

  statusLabel(s: string): string {
    const map: Record<string, string> = { planned: 'Planeado', confirmed: 'Confirmado', completed: 'Completado', cancelled: 'Cancelado' };
    return map[s] || s;
  }

  reasonLabel(r: string): string {
    const map: Record<string, string> = { lazer: 'Lazer', trabalho: 'Trabalho', estudo: 'Estudo', familia: 'Família', saude: 'Saúde', aventura: 'Aventura', cultura: 'Cultura', romance: 'Romance', outro: 'Outro' };
    return map[r] || r;
  }

  companionLabel(c: string): string {
    const map: Record<string, string> = { sozinho: 'Sozinho', casal: 'Casal', familia: 'Família', amigos: 'Amigos', grupo: 'Grupo' };
    return map[c] || c;
  }

  async saveItineraryItem(): Promise<void> {
    const id = this.travel.id;
    try {
      await this.auth.addItineraryItem(id, this.itForm);
      this.showItineraryForm = false;
      this.itForm = { day_number: 1, date: '', title: '', description: '', location: '', category: 'activity', budget: 0, start_time: '', end_time: '' };
      this.loadItinerary(id);
    } catch {}
  }

  async deleteItineraryItem(itemId: number): Promise<void> {
    if (!confirm('Eliminar este item?')) return;
    try { await this.auth.deleteItineraryItem(this.travel.id, itemId); this.loadItinerary(this.travel.id); } catch {}
  }

  async saveExpense(): Promise<void> {
    const id = this.travel.id;
    try {
      await this.auth.addExpense(id, { ...this.expForm, paid: this.expForm.paid ? 1 : 0 });
      this.showExpenseForm = false;
      this.expForm = { category: 'other', description: '', amount: 0, date: '', paid: false };
      this.loadExpenses(id);
    } catch {}
  }

  async deleteExpense(expenseId: number): Promise<void> {
    if (!confirm('Eliminar esta despesa?')) return;
    try { await this.auth.deleteExpense(this.travel.id, expenseId); this.loadExpenses(this.travel.id); } catch {}
  }

  async savePhoto(): Promise<void> {
    const id = this.travel.id;
    try {
      await this.auth.addPhoto(id, this.photoForm);
      this.showPhotoForm = false;
      this.photoForm = { url: '', caption: '' };
      this.loadPhotos(id);
    } catch {}
  }

  async deletePhoto(photoId: number): Promise<void> {
    if (!confirm('Eliminar esta foto?')) return;
    try { await this.auth.deletePhoto(this.travel.id, photoId); this.loadPhotos(this.travel.id); } catch {}
  }

  async deleteTravel(): Promise<void> {
    if (!confirm('Eliminar esta viagem?')) return;
    try { await this.auth.deleteTravel(this.travel.id); window.history.back(); } catch {}
  }
}
