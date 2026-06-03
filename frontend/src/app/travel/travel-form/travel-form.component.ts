import { Component, OnInit, OnDestroy, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { CommonModule } from '@angular/common';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-travel-form',
  standalone: true,
  imports: [FormsModule, CommonModule],
  template: `
    <div class="page fade-in">
      <div class="page-header">
        <h1 class="page-title">{{ isEdit ? 'Editar Viagem' : 'Nova Viagem' }}</h1>
      </div>

      <div class="grid grid-2" style="align-items:start;">
        <div class="card">
          <form (ngSubmit)="submit()">
            <div class="form-group">
              <label class="form-label">Destino</label>
              <input type="text" class="form-control" [(ngModel)]="form.destination" name="destination" required placeholder="Ex: Paris" (ngModelChange)="onDestinationChange()">
              <div class="form-hint">O clima será consultado automaticamente</div>
            </div>
            <div class="form-group">
              <label class="form-label">País (código ISO)</label>
              <input type="text" class="form-control" [(ngModel)]="form.country" name="country" required placeholder="Ex: FR" maxlength="2" style="width:100px;text-transform:uppercase;" (ngModelChange)="onDestinationChange()">
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Data de Início</label>
                <input type="date" class="form-control" [(ngModel)]="form.start_date" name="start_date" required (change)="filterForecast()">
              </div>
              <div class="form-group">
                <label class="form-label">Data de Fim</label>
                <input type="date" class="form-control" [(ngModel)]="form.end_date" name="end_date" required (change)="filterForecast()">
              </div>
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Orçamento</label>
                <input type="number" class="form-control" [(ngModel)]="form.budget" name="budget" min="0" step="0.01">
              </div>
              <div class="form-group">
                <label class="form-label">Moeda</label>
                <select class="form-control" [(ngModel)]="form.currency" name="currency">
                  <option value="EUR">EUR (€)</option>
                  <option value="USD">USD ($)</option>
                  <option value="BRL">BRL (R$)</option>
                  <option value="GBP">GBP (£)</option>
                  <option value="JPY">JPY (¥)</option>
                  <option value="CHF">CHF</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Estado</label>
              <select class="form-control" [(ngModel)]="form.status" name="status">
                <option value="planned">Planeado</option>
                <option value="confirmed">Confirmado</option>
                <option value="completed">Completado</option>
              </select>
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Motivo da Viagem</label>
                <select class="form-control" [(ngModel)]="form.reason" name="reason">
                  <option value="">Selecione...</option>
                  <option value="lazer">Lazer</option>
                  <option value="trabalho">Trabalho</option>
                  <option value="estudo">Estudo</option>
                  <option value="familia">Família</option>
                  <option value="saude">Saúde</option>
                  <option value="aventura">Aventura</option>
                  <option value="cultura">Cultura</option>
                  <option value="romance">Romance</option>
                  <option value="outro">Outro</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Acompanhante</label>
                <select class="form-control" [(ngModel)]="form.companion" name="companion">
                  <option value="">Selecione...</option>
                  <option value="sozinho">Sozinho</option>
                  <option value="casal">Casal</option>
                  <option value="familia">Família</option>
                  <option value="amigos">Amigos</option>
                  <option value="grupo">Grupo</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">O que mais gostou? (destaques)</label>
              <input type="text" class="form-control" [(ngModel)]="form.highlights" name="highlights" placeholder="Ex: Comida, paisagens, praias...">
            </div>
            <div class="form-group">
              <label class="form-label">Classificação ★</label>
              <div class="star-rating">
                <span *ngFor="let s of [1,2,3,4,5]" class="star" [class.active]="s <= (form.rating || 0)" (click)="form.rating = s">★</span>
              </div>
            </div>
            <div class="form-group" *ngIf="form.rating">
              <label class="form-label">Review</label>
              <textarea class="form-control" [(ngModel)]="form.review" name="review" placeholder="Conte-nos sobre a sua experiência..." rows="3"></textarea>
            </div>
            <div class="form-group">
              <label class="form-label">Notas</label>
              <textarea class="form-control" [(ngModel)]="form.notes" name="notes" placeholder="Informações úteis sobre a viagem..."></textarea>
            </div>
            <div class="flex gap-2">
              <button type="submit" class="btn btn-primary" [disabled]="loading">
                <span class="spinner" *ngIf="loading"></span>
                {{ isEdit ? 'Atualizar' : 'Criar' }} Viagem
              </button>
              <button type="button" class="btn btn-secondary" (click)="cancel()">Cancelar</button>
            </div>
          </form>
        </div>

        <div class="card weather-preview" *ngIf="weather || forecast.length">
          <div class="card-header"><h3 class="card-title">🌤 Clima em {{ form.destination }}</h3></div>

          <div class="weather-fav" *ngIf="advice" [ngClass]="'fav-' + advice.level">
            <span class="fav-icon">{{ advice.level === 'good' ? '✅' : advice.level === 'caution' ? '⚠️' : '❌' }}</span>
            <div class="fav-info">
              <span class="fav-title">{{ advice.title }}</span>
              <span class="fav-desc">{{ advice.description }}</span>
            </div>
          </div>

          <div class="weather-current" *ngIf="weather">
            <img class="weather-icon" [src]="'https://openweathermap.org/img/wn/' + weather.icon + '@2x.png'" alt="">
            <div class="weather-temp">{{ weather.temperature }}°C</div>
            <div class="weather-desc">{{ weather.description }}</div>
            <div class="weather-details">
              <span>💧 {{ weather.humidity }}%</span>
              <span>💨 {{ weather.wind_speed }} m/s</span>
              <span>☁️ {{ weather.clouds }}%</span>
            </div>
          </div>

          <div class="weather-forecast" *ngIf="filteredForecast.length">
            <h4 class="forecast-title">📅 Previsão para a viagem</h4>
            <div class="forecast-grid">
              <div *ngFor="let f of filteredForecast" class="forecast-day" [ngClass]="dayFavClass(f)">
                <span class="forecast-date">{{ f.date | date:'dd/MM' }}</span>
                <img [src]="'https://openweathermap.org/img/wn/' + f.icon + '.png'" alt="">
                <span class="forecast-temp">{{ f.temp }}°C</span>
                <span class="forecast-desc">{{ f.description }}</span>
              </div>
            </div>
          </div>

          <div class="weather-forecast" *ngIf="!filteredForecast.length && forecast.length">
            <h4 class="forecast-title">📅 Previsão próximos dias</h4>
            <div class="forecast-grid">
              <div *ngFor="let f of forecast.slice(0, 5)" class="forecast-day" [ngClass]="dayFavClass(f)">
                <span class="forecast-date">{{ f.date | date:'dd/MM' }}</span>
                <img [src]="'https://openweathermap.org/img/wn/' + f.icon + '.png'" alt="">
                <span class="forecast-temp">{{ f.temp }}°C</span>
                <span class="forecast-desc">{{ f.description }}</span>
              </div>
            </div>
          </div>

          <div class="weather-loading" *ngIf="weatherLoading">
            <div class="spinner"></div> A consultar clima...
          </div>
        </div>

        <div class="card weather-preview weather-placeholder" *ngIf="!weather && !forecast.length && !weatherLoading && form.destination">
          <p class="text-muted">⚠ Não foi possível obter o clima para {{ form.destination }}. Verifique o nome da cidade.</p>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .weather-preview { position: sticky; top: 5rem; }
    .weather-placeholder { padding: 2rem; text-align: center; }
    .weather-current { display: flex; flex-direction: column; align-items: center; padding: 1.5rem 0; text-align: center; }
    .weather-icon { width: 80px; height: 80px; }
    .weather-temp { font-size: 2.5rem; font-weight: 700; line-height: 1; }
    .weather-desc { font-size: 0.9375rem; color: var(--text-secondary); text-transform: capitalize; margin: 0.25rem 0 0.75rem; }
    .weather-details { display: flex; gap: 1.5rem; font-size: 0.8125rem; color: var(--text-secondary); }
    .weather-forecast { border-top: 1px solid var(--border); padding-top: 1rem; }
    .forecast-title { font-size: 0.875rem; font-weight: 600; margin-bottom: 0.75rem; }
    .forecast-grid { display: flex; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.5rem; }
    .forecast-day { display: flex; flex-direction: column; align-items: center; min-width: 80px; padding: 0.5rem; background: var(--gray-50); border-radius: var(--radius); text-align: center; }
    [data-theme="dark"] .forecast-day { background: var(--gray-100); }
    .forecast-date { font-size: 0.75rem; font-weight: 600; }
    .forecast-day img { width: 40px; height: 40px; }
    .forecast-temp { font-size: 1rem; font-weight: 700; }
    .forecast-desc { font-size: 0.6875rem; color: var(--text-secondary); }
    .weather-fav { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: var(--radius); margin-bottom: 1rem; font-size: 0.875rem; }
    .fav-good { background: #dcfce7; color: #166534; }
    .fav-caution { background: #fef3c7; color: #92400e; }
    .fav-bad { background: #fee2e2; color: #991b1b; }
    [data-theme="dark"] .fav-good { background: #052e16; color: #86efac; }
    [data-theme="dark"] .fav-caution { background: #451a03; color: #fbbf24; }
    [data-theme="dark"] .fav-bad { background: #7f1d1d; color: #fca5a5; }
    .fav-icon { font-size: 1.25rem; }
    .fav-info { display: flex; flex-direction: column; }
    .fav-title { font-weight: 600; }
    .fav-desc { font-size: 0.8125rem; opacity: 0.9; }
    .forecast-day { position: relative; }
    .forecast-day.fav-good { background: #dcfce7; }
    .forecast-day.fav-caution { background: #fef3c7; }
    .forecast-day.fav-bad { background: #fee2e2; }
    [data-theme="dark"] .forecast-day.fav-good { background: #052e16; }
    [data-theme="dark"] .forecast-day.fav-caution { background: #451a03; }
    [data-theme="dark"] .forecast-day.fav-bad { background: #7f1d1d; }
    .weather-loading { display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 2rem; color: var(--text-secondary); font-size: 0.875rem; }
    .star-rating { display: flex; gap: 0.25rem; }
    .star { font-size: 1.5rem; cursor: pointer; color: var(--gray-200); transition: color 0.15s; }
    .star.active, .star:hover { color: #f59e0b; }
    .star:hover { transform: scale(1.2); }
    [data-theme="dark"] .star { color: var(--gray-600); }
  `]
})
export class TravelFormComponent implements OnInit, OnDestroy {
  private auth = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  isEdit = false;
  loading = false;
  weatherLoading = false;
  weather: any = null;
  forecast: any[] = [];
  filteredForecast: any[] = [];
  private debounceTimer: any = null;

  get advice(): any {
    const days = this.filteredForecast.length ? this.filteredForecast : this.forecast;
    if (!days.length) return null;

    const badKeywords = ['thunderstorm', 'rain', 'snow', 'sleet', 'drizzle', 'storm', 'hurricane', 'tornado'];
    const cautionKeywords = ['clouds', 'mist', 'fog', 'overcast', 'smoke', 'haze', 'dust'];

    let badCount = 0;
    let cautionCount = 0;
    let goodCount = 0;
    let totalTemp = 0;

    for (const d of days) {
      const desc = (d.description || '').toLowerCase();
      totalTemp += d.temp || 0;

      if (badKeywords.some(k => desc.includes(k))) { badCount++; }
      else if (d.temp > 35 || d.temp < 0) { badCount++; }
      else if (cautionKeywords.some(k => desc.includes(k)) || (d.temp > 30 || d.temp < 10)) { cautionCount++; }
      else { goodCount++; }
    }

    const avgTemp = totalTemp / days.length;
    const total = days.length;

    if (badCount / total > 0.3) {
      return { level: 'bad', title: 'Clima desfavorável', description: `Previsão de condições adversas em ${Math.round(badCount/total*100)}% dos dias. Considere alterar as datas.` };
    }
    if (cautionCount / total > 0.4 || avgTemp > 30 || avgTemp < 10) {
      return { level: 'caution', title: 'Clima moderado', description: `Temperatura média de ${Math.round(avgTemp)}°C. Possível desconforto em alguns dias.` };
    }
    return { level: 'good', title: 'Clima favorável ✓', description: `Temperatura média de ${Math.round(avgTemp)}°C. Boas condições para viajar!` };
  }

  dayFavClass(f: any): string {
    const desc = (f.description || '').toLowerCase();
    const badKeywords = ['thunderstorm', 'rain', 'snow', 'sleet', 'drizzle', 'storm', 'hurricane', 'tornado'];
    const cautionKeywords = ['clouds', 'mist', 'fog', 'overcast', 'smoke', 'haze', 'dust'];
    if (badKeywords.some(k => desc.includes(k)) || f.temp > 35 || f.temp < 0) return 'fav-bad';
    if (cautionKeywords.some(k => desc.includes(k)) || f.temp > 30 || f.temp < 10) return 'fav-caution';
    return 'fav-good';
  }
  private debounceMs = 800;

  form: any = {
    destination: '', country: '', start_date: '', end_date: '',
    budget: 0, currency: 'EUR', status: 'planned', notes: '',
    reason: '', companion: '', highlights: '', rating: 0, review: ''
  };

  ngOnInit(): void {
    const id = this.route.snapshot.paramMap.get('id');
    if (id) {
      this.isEdit = true;
      this.loadTravel(Number(id));
    }
  }

  ngOnDestroy(): void {
    if (this.debounceTimer) clearTimeout(this.debounceTimer);
  }

  onDestinationChange(): void {
    if (this.debounceTimer) clearTimeout(this.debounceTimer);
    if (!this.form.destination || this.form.destination.length < 3) {
      this.weather = null;
      this.forecast = [];
      this.filteredForecast = [];
      return;
    }
    this.debounceTimer = setTimeout(() => this.fetchWeather(), this.debounceMs);
  }

  async fetchWeather(): Promise<void> {
    if (!this.form.destination) return;
    this.weatherLoading = true;
    this.weather = null;
    this.forecast = [];
    this.filteredForecast = [];
    try {
      const [currentRes, forecastRes] = await Promise.all([
        this.auth.getWeather(this.form.destination, this.form.country || undefined),
        this.auth.getForecast(this.form.destination, this.form.country || undefined),
      ]);
      if (currentRes?.success) this.weather = currentRes.weather;
      if (forecastRes?.success && Array.isArray(forecastRes.forecast)) {
        this.forecast = forecastRes.forecast;
        this.filterForecast();
      }
    } catch {} finally { this.weatherLoading = false; }
  }

  filterForecast(): void {
    if (!this.forecast.length) return;
    if (!this.form.start_date && !this.form.end_date) {
      this.filteredForecast = [];
      return;
    }
    const start = this.form.start_date ? new Date(this.form.start_date) : null;
    const end = this.form.end_date ? new Date(this.form.end_date) : null;
    this.filteredForecast = this.forecast.filter((f: any) => {
      if (!f.date) return false;
      const fDate = new Date(f.date.substring(0, 10) + 'T00:00:00');
      if (start && end) return fDate >= start && fDate <= end;
      if (start) return fDate >= start;
      if (end) return fDate <= end;
      return false;
    });
  }

  async loadTravel(id: number): Promise<void> {
    try {
      const res = await this.auth.getTravel(id);
      if (res.success) {
        const d = res.data || res;
        const t = d.travel || d;
        this.form = {
          destination: t.destination || '',
          country: t.country || '',
          start_date: t.start_date ? t.start_date.substring(0, 10) : '',
          end_date: t.end_date ? t.end_date.substring(0, 10) : '',
          budget: t.budget || 0,
          currency: t.currency || 'EUR',
          status: t.status || 'planned',
          notes: t.notes || '',
          reason: t.reason || '',
          companion: t.companion || '',
          highlights: t.highlights || '',
          rating: t.rating || 0,
          review: t.review || '',
        };
        if (this.form.destination) this.fetchWeather();
      }
    } catch {}
  }

  async submit(): Promise<void> {
    this.loading = true;
    try {
      if (this.isEdit) {
        const id = Number(this.route.snapshot.paramMap.get('id'));
        await this.auth.updateTravel(id, this.form);
      } else {
        await this.auth.createTravel(this.form);
      }
      this.router.navigate(['/travels']);
    } catch {} finally { this.loading = false; }
  }

  cancel(): void {
    window.history.back();
  }
}
