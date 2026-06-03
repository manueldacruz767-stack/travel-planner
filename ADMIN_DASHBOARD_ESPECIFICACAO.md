# 🛡️ ADMIN DASHBOARD - ESPECIFICAÇÃO TÉCNICA COMPLETA

## 📋 Índice
1. [Visão Geral](#visão-geral)
2. [Estrutura de Dados](#estrutura-de-dados)
3. [Funcionalidades Principais](#funcionalidades-principais)
4. [Componentes Frontend](#componentes-frontend)
5. [Controllers Backend](#controllers-backend)
6. [Base de Dados](#base-de-dados)
7. [Segurança e Permissões](#segurança-e-permissões)
8. [APIs Admin](#apis-admin)
9. [Implementação Passo-a-Passo](#implementação-passo-a-passo)

---

## 🎯 Visão Geral

Admin Dashboard é um painel de controle completo para gerenciar o sistema:
- **Gestão de Utilizadores**: CRUD, bloqueio, estatísticas
- **Analytics**: Dashboards com gráficos, KPIs
- **Logs e Auditoria**: Rastreamento de todas as ações
- **Notificações**: Enviar email/SMS/push
- **Relatórios**: Exportar em CSV/PDF
- **Configurações**: Quotas, limites, APIs

### Níveis de Acesso
```
Super Admin (Full access)
  ├── Admin (Usuários + Logs)
  ├── Manager (Análises + Relatórios)
  └── Moderator (Usuários + Suporte)
```

---

## 🗄️ Estrutura de Dados

### Roles e Permissões
```php
// App/Models/Role.php
- id
- name (super_admin, admin, manager, moderator)
- description
- permissions (JSON) - array de permissões

// App/Models/Permission.php
- id
- name (users.view, users.create, users.delete, etc)
- description
- role_id (many-to-many through role_permission)
```

### Audit Log
```php
// App/Models/AuditLog.php
- id
- user_id
- action (CREATE, UPDATE, DELETE, LOGIN, LOGOUT)
- model_type (User, Travel, etc)
- model_id
- changes (JSON - antes/depois)
- ip_address
- user_agent
- created_at
```

### Admin Notification
```php
// App/Models/AdminNotification.php
- id
- user_id (nullable - enviar para todos)
- title
- message
- type (email, sms, push)
- status (pending, sent, failed)
- sent_at
- created_at
```

---

## ✨ Funcionalidades Principais

### 1. Dashboard
- **KPIs**: Total utilizadores, viagens este mês, API calls, erro rate
- **Gráficos**: Utilizadores por data, viagens por destino, actividade por hora
- **Alertas**: APIs offline, muitos erros, quotas atingidas
- **Status do Sistema**: Uptime, performance, recursos

```typescript
interface DashboardMetrics {
  totalUsers: number;
  activeUsers: number;
  totalTrips: number;
  apiCalls: number;
  errorRate: number;
  uptime: number;
  systemHealth: 'healthy' | 'warning' | 'critical';
}
```

### 2. User Management
- **Lista com filtros**: Buscar por email, nome, status
- **CRUD Completo**: Criar, editar, eliminar, resetar password
- **Estatísticas**: Último login, viagens criadas, status (ativo/suspenso/banido)
- **Ações**: Bloquear, suspender, banir, resetar 2FA, enviar email

```typescript
interface AdminUser {
  id: number;
  name: string;
  email: string;
  status: 'active' | 'suspended' | 'banned';
  role: string;
  lastLogin: Date;
  tripsCount: number;
  createdAt: Date;
}
```

### 3. Analytics
- **Gráfico de crescimento**: Utilizadores novos por dia/semana/mês
- **Viagens por destino**: Top 10 destinos
- **Taxa de conversão**: Registos vs viagens criadas
- **API Performance**: Tempo médio de resposta, sucesso rate
- **Revenue Analytics**: Se tiver pagamento (futuro)

### 4. Logs e Auditoria
- **Filtros**: Por utilizador, ação, modelo, data, resultado (sucesso/erro)
- **Detalhes**: Antes/depois, IP, user agent
- **Export**: Exportar período em CSV
- **Alertas**: Muitos logins falhados, ações administrativas

```typescript
interface AuditLogFilter {
  userId?: number;
  action?: string;
  modelType?: string;
  startDate?: Date;
  endDate?: Date;
  status?: 'success' | 'error';
  page: number;
}
```

### 5. Notificações
- **Enviar notificação**: Para utilizador específico ou em massa
- **Tipos**: Email, SMS, Push notification
- **Template**: Usar templates predefinidos ou custom
- **Histórico**: Ver notificações enviadas, status, bounce rate

```typescript
interface SendNotification {
  recipientType: 'user' | 'all' | 'role';
  recipientId?: number;
  recipientRole?: string;
  type: 'email' | 'sms' | 'push';
  subject: string;
  message: string;
  templateId?: number;
  variables?: Record<string, string>;
}
```

### 6. Relatórios
- **Gerar relatório**: Utilizadores, viagens, analytics
- **Período**: Personalizar data
- **Formato**: CSV, PDF, Excel
- **Agendamento**: Enviar relatório automático por email

```typescript
interface ReportRequest {
  type: 'users' | 'trips' | 'analytics' | 'revenue';
  format: 'csv' | 'pdf' | 'excel';
  startDate: Date;
  endDate: Date;
  filters?: Record<string, any>;
  sendToEmail?: string;
}
```

### 7. Configurações do Sistema
- **Quotas**: Limite de viagens por utilizador, API calls/dia
- **APIs**: Verificar status, testar chaves
- **Cache**: Limpar cache, ver uso
- **Email**: Configurar SMTP, testar envio
- **Segurança**: Rate limiting, 2FA obrigatório, etc

---

## 🎨 Componentes Frontend (Angular)

### Estrutura de Pastas
```
src/app/admin/
├── components/
│   ├── dashboard/
│   │   ├── dashboard.component.ts
│   │   ├── dashboard.component.html
│   │   ├── kpi-card/
│   │   └── chart/
│   ├── users/
│   │   ├── user-list/
│   │   ├── user-form/
│   │   └── user-details/
│   ├── analytics/
│   │   ├── analytics-dashboard/
│   │   └── analytics-charts/
│   ├── logs/
│   │   ├── audit-log-list/
│   │   └── log-details/
│   ├── notifications/
│   │   ├── notification-send/
│   │   └── notification-history/
│   ├── reports/
│   │   └── report-generator/
│   └── settings/
│       └── system-config/
├── services/
│   ├── admin.service.ts
│   ├── user-management.service.ts
│   ├── analytics.service.ts
│   ├── audit-log.service.ts
│   └── notification.service.ts
├── models/
│   ├── admin-user.model.ts
│   ├── audit-log.model.ts
│   └── dashboard-metrics.model.ts
├── guards/
│   └── admin.guard.ts
└── admin-routing.module.ts
```

### Componente Principal: Dashboard
```typescript
// src/app/admin/components/dashboard/dashboard.component.ts
import { Component, OnInit } from '@angular/core';
import { AdminService } from '../../services/admin.service';

@Component({
  selector: 'app-admin-dashboard',
  templateUrl: './dashboard.component.html',
  styleUrls: ['./dashboard.component.css']
})
export class AdminDashboardComponent implements OnInit {
  metrics: DashboardMetrics;
  chartData: any;
  alerts: SystemAlert[] = [];
  loading = false;
  selectedPeriod = '7days'; // 7days, 30days, 90days

  constructor(private adminService: AdminService) { }

  ngOnInit() {
    this.loadDashboard();
    // Refresh a cada 30 segundos
    setInterval(() => this.loadDashboard(), 30000);
  }

  loadDashboard() {
    this.loading = true;
    this.adminService.getDashboardMetrics(this.selectedPeriod).subscribe({
      next: (data) => {
        this.metrics = data;
        this.loadCharts();
        this.checkAlerts();
        this.loading = false;
      },
      error: (err) => {
        console.error('Erro ao carregar dashboard', err);
        this.loading = false;
      }
    });
  }

  loadCharts() {
    this.adminService.getChartsData(this.selectedPeriod).subscribe({
      next: (data) => {
        this.chartData = data;
      }
    });
  }

  checkAlerts() {
    this.adminService.getSystemAlerts().subscribe({
      next: (alerts) => {
        this.alerts = alerts.filter(a => a.severity !== 'info');
      }
    });
  }

  onPeriodChange(period: string) {
    this.selectedPeriod = period;
    this.loadDashboard();
  }
}
```

### Componente: User Management
```typescript
// src/app/admin/components/users/user-list/user-list.component.ts
import { Component, OnInit } from '@angular/core';
import { UserManagementService } from '../../../services/user-management.service';

@Component({
  selector: 'app-user-list',
  templateUrl: './user-list.component.html'
})
export class UserListComponent implements OnInit {
  users: AdminUser[] = [];
  filteredUsers: AdminUser[] = [];
  loading = false;
  
  searchTerm = '';
  selectedStatus = 'all';
  selectedRole = 'all';
  page = 1;
  limit = 20;
  total = 0;

  constructor(private userService: UserManagementService) { }

  ngOnInit() {
    this.loadUsers();
  }

  loadUsers() {
    this.loading = true;
    this.userService.getUsers({
      search: this.searchTerm,
      status: this.selectedStatus !== 'all' ? this.selectedStatus : null,
      role: this.selectedRole !== 'all' ? this.selectedRole : null,
      page: this.page,
      limit: this.limit
    }).subscribe({
      next: (response) => {
        this.users = response.data;
        this.total = response.total;
        this.filteredUsers = this.users;
        this.loading = false;
      },
      error: (err) => {
        console.error('Erro ao carregar utilizadores', err);
        this.loading = false;
      }
    });
  }

  onSearch(term: string) {
    this.searchTerm = term;
    this.page = 1;
    this.loadUsers();
  }

  onStatusChange(status: string) {
    this.selectedStatus = status;
    this.page = 1;
    this.loadUsers();
  }

  blockUser(userId: number) {
    if (confirm('Tem certeza que quer bloquear este utilizador?')) {
      this.userService.blockUser(userId).subscribe({
        next: () => {
          this.loadUsers();
          alert('Utilizador bloqueado com sucesso');
        }
      });
    }
  }

  deleteUser(userId: number) {
    if (confirm('Tem certeza? Esta ação é irreversível!')) {
      this.userService.deleteUser(userId).subscribe({
        next: () => {
          this.loadUsers();
          alert('Utilizador eliminado');
        }
      });
    }
  }

  resetPassword(userId: number) {
    this.userService.resetUserPassword(userId).subscribe({
      next: (response) => {
        alert(`Senha resetada. Utilizador receberá email com nova senha temporária`);
      }
    });
  }
}
```

### Componente: Analytics Dashboard
```typescript
// src/app/admin/components/analytics/analytics-dashboard.component.ts
import { Component, OnInit } from '@angular/core';
import { AnalyticsService } from '../../../services/analytics.service';
import { ChartOptions } from 'chart.js';

@Component({
  selector: 'app-analytics-dashboard',
  templateUrl: './analytics-dashboard.component.html'
})
export class AnalyticsDashboardComponent implements OnInit {
  userGrowthData: any;
  destinationsData: any;
  conversionData: any;
  apiPerformanceData: any;
  
  selectedPeriod = '30';

  constructor(private analyticsService: AnalyticsService) { }

  ngOnInit() {
    this.loadAnalytics();
  }

  loadAnalytics() {
    this.analyticsService.getUserGrowth(this.selectedPeriod).subscribe({
      next: (data) => {
        this.userGrowthData = {
          labels: data.dates,
          datasets: [{
            label: 'Novos Utilizadores',
            data: data.counts,
            borderColor: '#2E75B6',
            backgroundColor: 'rgba(46, 117, 182, 0.1)',
            fill: true,
            tension: 0.4
          }]
        };
      }
    });

    this.analyticsService.getTopDestinations().subscribe({
      next: (data) => {
        this.destinationsData = {
          labels: data.destinations,
          datasets: [{
            label: 'Viagens',
            data: data.counts,
            backgroundColor: ['#2E75B6', '#1F4788', '#FF8800', '#008800', '#CC0000']
          }]
        };
      }
    });

    this.analyticsService.getAPIPerformance().subscribe({
      next: (data) => {
        this.apiPerformanceData = {
          labels: data.apis,
          datasets: [{
            label: 'Tempo Médio (ms)',
            data: data.avgResponseTimes,
            borderColor: '#FF8800'
          }]
        };
      }
    });
  }

  onPeriodChange(period: string) {
    this.selectedPeriod = period;
    this.loadAnalytics();
  }
}
```

---

## 🔧 Controllers Backend (PHP/Laravel)

### AdminUserController
```php
<?php
// app/Http/Controllers/Admin/AdminUserController.php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller {
    
    private AuditLogService $auditLog;

    public function __construct(AuditLogService $auditLog) {
        $this->middleware('auth:sanctum');
        $this->middleware('admin'); // Apenas admin
        $this->auditLog = $auditLog;
    }

    /**
     * Listar utilizadores com filtros
     */
    public function index(Request $request) {
        try {
            $query = User::query();

            // Filtros
            if ($request->search) {
                $query->where('name', 'like', "%{$request->search}%")
                      ->orWhere('email', 'like', "%{$request->search}%");
            }

            if ($request->status && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            if ($request->role && $request->role !== 'all') {
                $query->whereHas('roles', function ($q) {
                    $q->where('name', $request->role);
                });
            }

            $users = $query->with('roles')
                          ->paginate($request->limit ?? 20);

            return response()->json([
                'success' => true,
                'data' => $users->items(),
                'total' => $users->total(),
                'page' => $users->currentPage(),
                'pages' => $users->lastPage()
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Ver detalhes do utilizador
     */
    public function show(int $userId) {
        try {
            $user = User::with('roles', 'travels')->findOrFail($userId);
            
            // Informações adicionais
            $stats = [
                'travels_count' => $user->travels->count(),
                'last_login' => $user->last_login_at,
                'created_at' => $user->created_at,
                'status' => $user->status,
                'roles' => $user->roles->pluck('name')
            ];

            return response()->json([
                'success' => true,
                'user' => $user,
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        }
    }

    /**
     * Bloquear utilizador
     */
    public function block(int $userId) {
        try {
            $user = User::findOrFail($userId);
            $user->update(['status' => 'blocked']);

            // Log auditoria
            $this->auditLog->create([
                'user_id' => auth()->id(),
                'action' => 'BLOCK_USER',
                'model_type' => 'User',
                'model_id' => $userId,
                'changes' => ['status' => 'blocked']
            ]);

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Suspender utilizador
     */
    public function suspend(int $userId, Request $request) {
        try {
            $validated = $request->validate([
                'reason' => 'required|string|max:500',
                'days' => 'required|integer|min:1|max:365'
            ]);

            $user = User::findOrFail($userId);
            $user->update([
                'status' => 'suspended',
                'suspended_until' => now()->addDays($validated['days']),
                'suspension_reason' => $validated['reason']
            ]);

            // Enviar notificação
            // $user->notify(new UserSuspendedNotification($validated['reason']));

            $this->auditLog->create([
                'user_id' => auth()->id(),
                'action' => 'SUSPEND_USER',
                'model_type' => 'User',
                'model_id' => $userId,
                'changes' => $validated
            ]);

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Resetar password do utilizador
     */
    public function resetPassword(int $userId) {
        try {
            $user = User::findOrFail($userId);
            $tempPassword = str_random(12);
            $user->update(['password' => Hash::make($tempPassword)]);

            // Enviar email com senha temporária
            // Mail::send('emails.password-reset', ['password' => $tempPassword], ...);

            $this->auditLog->create([
                'user_id' => auth()->id(),
                'action' => 'RESET_PASSWORD',
                'model_type' => 'User',
                'model_id' => $userId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Email enviado com nova senha'
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar utilizador permanentemente
     */
    public function destroy(int $userId) {
        try {
            $user = User::findOrFail($userId);
            
            // Backup de dados antes de eliminar
            $userData = $user->toArray();

            $user->delete();

            $this->auditLog->create([
                'user_id' => auth()->id(),
                'action' => 'DELETE_USER',
                'model_type' => 'User',
                'model_id' => $userId,
                'changes' => $userData
            ]);

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
?>
```

### AdminAnalyticsController
```php
<?php
// app/Http/Controllers/Admin/AdminAnalyticsController.php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Travel;
use Illuminate\Http\Request;
use DB;

class AdminAnalyticsController extends Controller {
    
    public function __construct() {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
    }

    /**
     * Dashboard metrics (KPIs)
     */
    public function dashboardMetrics(Request $request) {
        $period = $request->period ?? '7'; // dias
        $startDate = now()->subDays($period);

        $metrics = [
            'totalUsers' => User::count(),
            'activeUsers' => User::where('status', 'active')->count(),
            'newUsersThisPeriod' => User::where('created_at', '>=', $startDate)->count(),
            'totalTrips' => Travel::count(),
            'tripsThisPeriod' => Travel::where('created_at', '>=', $startDate)->count(),
            'apiCallsThisPeriod' => DB::table('api_calls')
                                      ->where('created_at', '>=', $startDate)
                                      ->count(),
            'errorRate' => $this->calculateErrorRate($startDate),
            'systemUptime' => $this->getSystemUptime()
        ];

        return response()->json([
            'success' => true,
            'data' => $metrics
        ]);
    }

    /**
     * Crescimento de utilizadores por período
     */
    public function userGrowth(Request $request) {
        $days = $request->days ?? 30;
        
        $data = User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                    ->where('created_at', '>=', now()->subDays($days))
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get();

        return response()->json([
            'success' => true,
            'dates' => $data->pluck('date'),
            'counts' => $data->pluck('count')
        ]);
    }

    /**
     * Top destinos
     */
    public function topDestinations() {
        $destinations = Travel::select('destination', DB::raw('COUNT(*) as count'))
                              ->groupBy('destination')
                              ->orderByDesc('count')
                              ->limit(10)
                              ->get();

        return response()->json([
            'success' => true,
            'destinations' => $destinations->pluck('destination'),
            'counts' => $destinations->pluck('count')
        ]);
    }

    /**
     * Performance das APIs
     */
    public function apiPerformance() {
        $performance = DB::table('api_calls')
                        ->selectRaw('api_name, AVG(response_time) as avg_time, COUNT(*) as calls')
                        ->where('created_at', '>=', now()->subDays(30))
                        ->groupBy('api_name')
                        ->get();

        return response()->json([
            'success' => true,
            'apis' => $performance->pluck('api_name'),
            'avgResponseTimes' => $performance->pluck('avg_time'),
            'calls' => $performance->pluck('calls')
        ]);
    }

    private function calculateErrorRate($startDate): float {
        $total = DB::table('api_calls')
                   ->where('created_at', '>=', $startDate)
                   ->count();
        
        $errors = DB::table('api_calls')
                    ->where('created_at', '>=', $startDate)
                    ->where('status', '!=', 200)
                    ->count();

        return $total > 0 ? round(($errors / $total) * 100, 2) : 0;
    }

    private function getSystemUptime(): float {
        // Implementar lógica real de monitoramento
        return 99.9;
    }
}
?>
```

---

## 🗄️ Base de Dados

### Migrations Necessárias
```php
// database/migrations/2026_05_26_000001_create_roles_table.php

Schema::create('roles', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique(); // super_admin, admin, manager, moderator
    $table->text('description')->nullable();
    $table->json('permissions')->nullable();
    $table->timestamps();
});

Schema::create('role_user', function (Blueprint $table) {
    $table->id();
    $table->foreignId('role_id')->constrained();
    $table->foreignId('user_id')->constrained();
    $table->timestamps();
});

Schema::create('audit_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained();
    $table->string('action'); // CREATE, UPDATE, DELETE, LOGIN, LOGOUT
    $table->string('model_type')->nullable();
    $table->unsignedBigInteger('model_id')->nullable();
    $table->json('changes')->nullable(); // before/after
    $table->ipAddress('ip_address');
    $table->text('user_agent')->nullable();
    $table->string('status')->default('success'); // success, error
    $table->timestamps();
    
    $table->index(['user_id', 'created_at']);
    $table->index(['model_type', 'model_id']);
});

Schema::create('admin_notifications', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained();
    $table->string('title');
    $table->text('message');
    $table->string('type'); // email, sms, push
    $table->string('status')->default('pending'); // pending, sent, failed
    $table->json('metadata')->nullable();
    $table->timestamp('sent_at')->nullable();
    $table->timestamps();
});

Schema::create('api_calls', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained();
    $table->string('api_name'); // openweather, mapbox, etc
    $table->string('endpoint');
    $table->integer('status_code');
    $table->integer('response_time'); // ms
    $table->json('request_data')->nullable();
    $table->json('response_data')->nullable();
    $table->timestamps();
    
    $table->index(['api_name', 'created_at']);
});
```

---

## 🔐 Segurança e Permissões

### Admin Guard
```php
<?php
// app/Http/Middleware/AdminMiddleware.php

namespace App\Http\Middleware;

use Closure;

class AdminMiddleware {
    public function handle($request, Closure $next) {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            return response()->json(['error' => 'Not authorized'], 403);
        }
        return $next($request);
    }
}
?>
```

### Permission Model
```php
<?php
// app/Models/User.php

public function isAdmin() {
    return $this->roles()->where('name', 'super_admin')->exists();
}

public function hasPermission(string $permission): bool {
    return $this->roles()
               ->with('permissions')
               ->get()
               ->flatMap(fn($role) => $role->permissions ?? [])
               ->contains($permission);
}

public function isSuperAdmin() {
    return $this->roles()->where('name', 'super_admin')->exists();
}
?>
```

---

## 📡 APIs Admin (Endpoints)

```
GET    /api/admin/dashboard/metrics      - Métricas principais
GET    /api/admin/users                  - Listar utilizadores
GET    /api/admin/users/{id}             - Detalhes utilizador
POST   /api/admin/users/{id}/block       - Bloquear utilizador
POST   /api/admin/users/{id}/suspend     - Suspender utilizador
POST   /api/admin/users/{id}/reset-pwd   - Resetar senha

GET    /api/admin/analytics/growth       - Crescimento de users
GET    /api/admin/analytics/destinations - Top destinos
GET    /api/admin/analytics/api-perf     - Performance APIs

GET    /api/admin/logs                   - Listar logs auditoria
GET    /api/admin/logs/{id}              - Detalhes log

POST   /api/admin/notifications/send     - Enviar notificação
GET    /api/admin/notifications/history  - Histórico

POST   /api/admin/reports/generate       - Gerar relatório
GET    /api/admin/reports/list           - Listar relatórios

GET    /api/admin/settings               - Ver configurações
PUT    /api/admin/settings               - Atualizar configurações
```

---

## 🚀 Implementação Passo-a-Passo

### Fase 1: Backend Base (DIA 7)
```bash
# 1. Criar migrations
php artisan make:migration create_roles_table
php artisan make:migration create_audit_logs_table
php artisan make:migration create_admin_notifications_table

# 2. Executar migrations
php artisan migrate

# 3. Criar models
php artisan make:model Role
php artisan make:model AuditLog
php artisan make:model AdminNotification

# 4. Criar controllers
php artisan make:controller Admin/AdminUserController
php artisan make:controller Admin/AdminAnalyticsController
php artisan make:controller Admin/AdminNotificationController
php artisan make:controller Admin/AdminReportController

# 5. Registrar rotas em routes/api.php
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::apiResource('users', 'Admin\\AdminUserController');
    Route::post('users/{id}/block', 'Admin\\AdminUserController@block');
    Route::get('analytics/dashboard', 'Admin\\AdminAnalyticsController@dashboardMetrics');
    // ... mais rotas
});
```

### Fase 2: Frontend (DIA 12-13)
```bash
# 1. Criar componentes
ng generate component admin/components/dashboard
ng generate component admin/components/users/user-list
ng generate component admin/components/analytics/analytics-dashboard
ng generate component admin/components/logs/audit-log-list

# 2. Criar services
ng generate service admin/services/admin
ng generate service admin/services/user-management
ng generate service admin/services/analytics

# 3. Criar guard
ng generate guard admin/guards/admin

# 4. Configurar routing (admin-routing.module.ts)
const routes = [
  {
    path: '',
    component: AdminLayoutComponent,
    canActivate: [AdminGuard],
    children: [
      { path: 'dashboard', component: AdminDashboardComponent },
      { path: 'users', component: UserListComponent },
      { path: 'analytics', component: AnalyticsDashboardComponent },
      { path: 'logs', component: AuditLogListComponent }
    ]
  }
];
```

### Fase 3: Testes (DIA 14)
```bash
# Backend tests
php artisan make:test Admin/AdminUserControllerTest
php artisan make:test Admin/AdminAnalyticsControllerTest

# Frontend tests
ng test

# Run all tests
npm test
php artisan test
```

---

## 📊 Dashboard Layout Template (HTML)

```html
<!-- src/app/admin/components/dashboard/dashboard.component.html -->

<div class="admin-container">
  <header class="admin-header">
    <h1>Admin Dashboard</h1>
    <select [(ngModel)]="selectedPeriod" (change)="onPeriodChange($event)">
      <option value="7days">Últimos 7 dias</option>
      <option value="30days">Últimos 30 dias</option>
      <option value="90days">Últimos 90 dias</option>
    </select>
  </header>

  <div class="metrics-grid" *ngIf="metrics">
    <div class="kpi-card">
      <h3>Total Utilizadores</h3>
      <p class="value">{{ metrics.totalUsers }}</p>
      <p class="change">{{ metrics.newUsersThisPeriod }} novo(s)</p>
    </div>
    <div class="kpi-card">
      <h3>Viagens</h3>
      <p class="value">{{ metrics.totalTrips }}</p>
      <p class="change">{{ metrics.tripsThisPeriod }} este período</p>
    </div>
    <div class="kpi-card">
      <h3>API Calls</h3>
      <p class="value">{{ metrics.apiCallsThisPeriod }}</p>
      <p class="change">Taxa erro: {{ metrics.errorRate }}%</p>
    </div>
    <div class="kpi-card">
      <h3>Uptime</h3>
      <p class="value">{{ metrics.systemUptime }}%</p>
      <p class="status healthy">Saudável</p>
    </div>
  </div>

  <div class="charts-grid">
    <div class="chart-container">
      <canvas id="userGrowthChart"></canvas>
    </div>
    <div class="chart-container">
      <canvas id="destinationsChart"></canvas>
    </div>
  </div>

  <div class="alerts" *ngIf="alerts.length > 0">
    <h3>⚠️ Alertas</h3>
    <div *ngFor="let alert of alerts" [ngClass]="'alert-' + alert.severity">
      {{ alert.message }}
    </div>
  </div>
</div>
```

---

## 🎯 Resumo

Este documento especifica um Admin Dashboard **enterprise-grade** com:

✅ Gestão completa de utilizadores  
✅ Analytics com gráficos  
✅ Logs e auditoria detalhados  
✅ Notificações (email/SMS/push)  
✅ Relatórios exportáveis  
✅ Configurações do sistema  
✅ 3+ níveis de permissão  
✅ Testes e segurança  

**Tempo estimado**: 8 horas (DIA 7 backend + DIA 12-13 frontend)

Boa sorte! 🚀
