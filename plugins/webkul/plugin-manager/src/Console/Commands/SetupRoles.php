<?php

namespace Webkul\PluginManager\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar as SpatiePermissionRegistrar;
use Webkul\Employee\Models\Employee;
use Webkul\Security\Enums\PermissionType;
use Webkul\Security\Models\Permission;
use Webkul\Security\Models\Role;
use Webkul\Security\Models\User;
use Webkul\Security\PermissionRegistrar;
use Webkul\Support\Models\Company;

class SetupRoles extends Command
{
    protected $signature = 'erp:roles
                            {--with-users : Also create one sample user for every role.}
                            {--password= : Password for new sample users. A random one is made when it is left out.}';

    protected $description = 'Create or refresh the Owner, Salesperson, Accountant and Finance Manager roles.';

    protected const GUARD = 'web';

    protected const READ = ['view_any', 'view'];

    protected const WORK = ['view_any', 'view', 'create', 'update'];

    protected const WORK_AND_DELETE = ['view_any', 'view', 'create', 'update', 'delete'];

    protected const FULL = [
        'view_any',
        'view',
        'create',
        'update',
        'delete',
        'delete_any',
        'force_delete',
        'force_delete_any',
        'restore',
        'restore_any',
        'reorder',
    ];

    protected const ACCOUNTING_PREFIXES = ['accounting', 'account', 'invoice'];

    protected const CONTACT_PREFIXES = ['contact', 'partner'];

    /**
     * Widgets that rank one person against another. Only managers see them.
     */
    protected const PERSON_RANKING_WIDGETS = [
        'widget_crm_salesperson_won_revenue_chart',
        'widget_invoice_salesperson_performance_chart',
        'widget_sale_sales_person_performance_chart',
        'widget_project_top_assignees_widget',
    ];

    /**
     * @var array<string, string>
     */
    protected const SAMPLE_EMAILS = [
        'owner'           => 'owner@example.com',
        'salesperson'     => 'sales@example.com',
        'accountant'      => 'accountant@example.com',
        'finance-manager' => 'finance@example.com',
    ];

    /**
     * @var array<string, true>
     */
    protected array $existingPermissions = [];

    public function handle(): int
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            $this->error('The ERP is not installed yet. Run php artisan erp:install first.');

            return self::FAILURE;
        }

        $this->existingPermissions = Permission::query()
            ->where('guard_name', self::GUARD)
            ->pluck('name')
            ->flip()
            ->map(fn (): bool => true)
            ->all();

        if ($this->existingPermissions === []) {
            $this->error('No permissions were found. Install at least one module first.');

            return self::FAILURE;
        }

        $roles = [];

        foreach ($this->roleDefinitions() as $key => $definition) {
            $role = $this->findOrCreateRole($key);

            $permissions = $this->onlyExisting($definition['permissions']);

            $role->syncPermissions($permissions);

            $roles[$key] = [
                'role'                => $role,
                'resource_permission' => $definition['resource_permission'],
            ];

            $this->line(sprintf('  %s: %d permissions', $role->getRawOriginal('name'), count($permissions)));
        }

        $this->forgetCachedPermissions();

        $this->info('Roles are ready.');

        if ($this->option('with-users')) {
            $this->createSampleUsers($roles);
        }

        $this->newLine();
        $this->line('Run this command again after you install another module, so the roles pick up its permissions.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, array{resource_permission: PermissionType, permissions: list<string>}>
     */
    protected function roleDefinitions(): array
    {
        $common = $this->commonPermissions();

        return [
            'owner' => [
                'resource_permission' => PermissionType::GLOBAL,
                'permissions'         => $this->ownerPermissions(),
            ],
            'salesperson' => [
                'resource_permission' => PermissionType::INDIVIDUAL,
                'permissions'         => $this->withoutPersonRanking([...$common, ...$this->salespersonPermissions()]),
            ],
            'accountant' => [
                'resource_permission' => PermissionType::GLOBAL,
                'permissions'         => $this->withoutPersonRanking([...$common, ...$this->accountantPermissions()]),
            ],
            'finance-manager' => [
                'resource_permission' => PermissionType::GLOBAL,
                'permissions'         => $this->withoutPersonRanking(
                    [...$common, ...$this->financeManagerPermissions()],
                    except: ['widget_invoice_salesperson_performance_chart'],
                ),
            ],
        ];
    }

    /**
     * What every person in the company needs: their own day, profile, help and time off.
     *
     * @return list<string>
     */
    protected function commonPermissions(): array
    {
        return [
            'page_gamification_today',
            'page_support_profile',
            'page_support_help',
            'page_time_off_dashboard',
            'widget_time_off_my_time_off_widget',
            'widget_time_off_calendar_widget',
            ...$this->grant(self::WORK_AND_DELETE, ['time_off'], ['my::time::off']),
            ...$this->grant(['view_any', 'view', 'create'], ['time_off'], ['my::allocation']),
        ];
    }

    /**
     * Everything except installing and removing modules.
     *
     * @return list<string>
     */
    protected function ownerPermissions(): array
    {
        return collect(array_keys($this->existingPermissions))
            ->reject(fn (string $name): bool => Str::endsWith($name, '_plugin_manager_plugin'))
            ->values()
            ->all();
    }

    /**
     * No configuration page in any module. The contact_* tag, title, industry, bank and
     * bank account permissions open the Contacts › Configuration lists, so only the
     * partner_* ones are granted: they cover the bank accounts tab of a contact.
     *
     * @return list<string>
     */
    protected function salespersonPermissions(): array
    {
        return [
            ...$this->grant(self::WORK, ['crm'], ['lead', 'opportunity', 'quotation', 'customer', 'activity']),
            ...$this->grant(['delete'], ['crm'], ['lead', 'opportunity', 'activity']),
            ...$this->grant(['view_any'], ['crm'], ['lead::analysis', 'pipeline::analysis', 'activity::analysis', 'forecast']),
            'page_crm_c_r_m_dashboard',
            'widget_crm_c_r_m_stats_overview',
            'widget_crm_leads_by_source_chart',
            'widget_crm_pipeline_by_stage_chart',
            'widget_crm_top_opportunities_table',
            'widget_crm_won_revenue_chart',

            ...$this->grant(self::WORK, ['sale'], ['quotation', 'order', 'customer']),
            ...$this->grant(['delete'], ['sale'], ['quotation']),
            ...$this->grant(self::READ, ['sale'], [
                'product',
                'order::invoice',
                'order::delivery',
                'quotation::invoice',
                'quotation::delivery',
                'order::to::invoice',
                'order::to::upsell',
                'sale::customer::invoice',
            ]),
            'page_sale_sales_dashboard',
            'widget_sale_monthly_sales_chart',
            'widget_sale_revenue_by_category_chart',
            'widget_sale_sale_stats_overview',
            'widget_sale_top_customers_table',
            'widget_sale_top_products_table',
            'widget_sale_top_quotations_table',
            'widget_sale_top_sales_orders_table',

            ...$this->grant(self::WORK, self::CONTACT_PREFIXES, ['partner', 'address']),
            ...$this->grant(self::WORK, ['partner'], ['bank::account']),
            ...$this->grant(self::READ, ['partner'], ['tag', 'title', 'industry', 'bank']),
            ...$this->grant(self::READ, ['contact'], ['contact::invoice']),

            ...$this->grant(self::READ, ['product'], ['product', 'category']),

            ...$this->grant(self::WORK, ['project'], ['task']),
            ...$this->grant(self::READ, ['project'], ['project', 'milestone']),
            'page_project_dashboard',
            'widget_project_stats_overview_widget',
            'widget_project_task_by_stage_chart',
            'widget_project_task_by_state_chart',
            'widget_project_top_projects_widget',
        ];
    }

    /**
     * @return list<string>
     */
    protected function accountantPermissions(): array
    {
        return [
            ...$this->grant(self::WORK_AND_DELETE, self::ACCOUNTING_PREFIXES, $this->accountingDocuments()),
            ...$this->grant(self::WORK, self::ACCOUNTING_PREFIXES, $this->accountingPartners()),
            ...$this->grant(self::READ, self::ACCOUNTING_PREFIXES, $this->accountingConfiguration()),
            ...$this->accountingReports(),
            'page_invoice_invoices',
            'widget_invoice_bill_stats_widget',
            'widget_invoice_customer_revenue_chart',
            'widget_invoice_invoice_stats_widget',
            'widget_invoice_invoice_status_chart',
            'widget_invoice_revenue_over_time_widget',
            'widget_invoice_top_bills_widget',
            'widget_invoice_top_invoices_widget',

            ...$this->grant(self::WORK, self::CONTACT_PREFIXES, ['partner', 'address', 'bank::account']),
            ...$this->grant(self::READ, self::CONTACT_PREFIXES, ['tag', 'title', 'industry', 'bank']),
            ...$this->grant(self::READ, ['contact'], ['contact::invoice', 'contact::bill']),

            ...$this->grant(self::READ, ['product'], ['product', 'category']),

            ...$this->grant(self::READ, ['sale'], ['order', 'quotation', 'customer', 'order::invoice', 'quotation::invoice', 'order::to::invoice']),
        ];
    }

    /**
     * @return list<string>
     */
    protected function financeManagerPermissions(): array
    {
        $accountingResources = [
            ...$this->accountingDocuments(),
            ...$this->accountingPartners(),
            ...$this->accountingConfiguration(),
        ];

        return [
            ...$this->accountantPermissions(),
            ...$this->grant(self::FULL, self::ACCOUNTING_PREFIXES, $accountingResources),
            ...$this->pagesStartingWith('page_accounting_'),
            ...$this->pagesStartingWith('page_invoice_'),
            ...$this->pagesStartingWith('widget_invoice_'),

            ...$this->grant(self::FULL, ['support'], ['currency', 'bank']),
            ...$this->grant(self::FULL, self::CONTACT_PREFIXES, ['bank']),
            'page_security_manage_currency',

            ...$this->grant(['delete'], self::CONTACT_PREFIXES, ['partner', 'address', 'bank::account']),

            'page_sale_sales_dashboard',
            'widget_sale_monthly_sales_chart',
            'widget_sale_revenue_by_category_chart',
            'widget_sale_sale_stats_overview',
            'widget_sale_top_customers_table',
            'widget_sale_top_products_table',
            'widget_sale_top_quotations_table',
            'widget_sale_top_sales_orders_table',
        ];
    }

    /**
     * Day-to-day accounting documents.
     *
     * @return list<string>
     */
    protected function accountingDocuments(): array
    {
        return [
            'invoice',
            'customer::invoice',
            'bill',
            'vendor::bill',
            'credit::note',
            'refund',
            'payment',
            'journal::entry',
            'journal::item',
        ];
    }

    /**
     * Customers and vendors inside the accounting modules. The Accountant creates and
     * edits them; only the Finance Manager deletes them.
     *
     * @return list<string>
     */
    protected function accountingPartners(): array
    {
        return [
            'customer',
            'vendor',
            'partner',
        ];
    }

    /**
     * Accounting set-up that changes how every posting works.
     *
     * @return list<string>
     */
    protected function accountingConfiguration(): array
    {
        return [
            'account',
            'account::tag',
            'tax',
            'tax::group',
            'journal',
            'fiscal::position',
            'payment::term',
            'incoterm',
            'currency',
            'cash::rounding',
            'bank::account',
            'product',
            'product::category',
            'product::attribute',
        ];
    }

    /**
     * @return list<string>
     */
    protected function accountingReports(): array
    {
        return [
            'page_accounting_overview',
            'page_accounting_aged_payable',
            'page_accounting_aged_receivable',
            'page_accounting_balance_sheet',
            'page_accounting_general_ledger',
            'page_accounting_partner_ledger',
            'page_accounting_profit_loss',
            'page_accounting_trial_balance',
        ];
    }

    /**
     * @return list<string>
     */
    protected function pagesStartingWith(string $prefix): array
    {
        return collect(array_keys($this->existingPermissions))
            ->filter(fn (string $name): bool => Str::startsWith($name, $prefix))
            ->values()
            ->all();
    }

    /**
     * Keep person-against-person rankings away from people who do not manage that team.
     *
     * @param  list<string>  $names
     * @param  list<string>  $except
     * @return list<string>
     */
    protected function withoutPersonRanking(array $names, array $except = []): array
    {
        $blocked = array_diff(self::PERSON_RANKING_WIDGETS, $except);

        return array_values(array_filter($names, fn (string $name): bool => ! in_array($name, $blocked, true)));
    }

    /**
     * @param  list<string>  $actions
     * @param  list<string>  $prefixes
     * @param  list<string>  $resources
     * @return list<string>
     */
    protected function grant(array $actions, array $prefixes, array $resources): array
    {
        $names = [];

        foreach ($actions as $action) {
            foreach ($prefixes as $prefix) {
                foreach ($resources as $resource) {
                    $names[] = "{$action}_{$prefix}_{$resource}";
                }
            }
        }

        return $names;
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    protected function onlyExisting(array $names): array
    {
        return collect($names)
            ->unique()
            ->filter(fn (string $name): bool => isset($this->existingPermissions[$name]))
            ->sort()
            ->values()
            ->all();
    }

    protected function findOrCreateRole(string $key): Role
    {
        $names = $this->roleNamesInEveryLocale($key);

        $role = Role::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', $names)
            ->first();

        if ($role) {
            return $role;
        }

        return Role::query()->create([
            'name'       => $this->roleName($key),
            'guard_name' => self::GUARD,
        ]);
    }

    protected function roleName(string $key, ?string $locale = null): string
    {
        return __("plugin-manager::roles.{$key}", [], $locale);
    }

    /**
     * @return list<string>
     */
    protected function roleNamesInEveryLocale(string $key): array
    {
        $locales = array_keys(config('app.supported_locales', ['en' => []]));

        return collect($locales)
            ->push(config('app.locale'), config('app.fallback_locale'))
            ->filter()
            ->unique()
            ->map(fn (string $locale): string => $this->roleName($key, $locale))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, array{role: Role, resource_permission: PermissionType}>  $roles
     */
    protected function createSampleUsers(array $roles): void
    {
        $company = Company::query()->orderBy('id')->first();

        if (! $company) {
            $this->error('No company was found, so no sample users were made.');

            return;
        }

        $creatorId = User::query()->orderBy('id')->value('id');

        $chosenPassword = $this->option('password');

        $rows = [];

        foreach ($roles as $key => $entry) {
            $email = self::SAMPLE_EMAILS[$key];

            $user = User::withTrashed()->where('email', $email)->first();

            $isNew = ! $user;

            $password = $chosenPassword ?: ($isNew ? Str::password(12, symbols: false) : null);

            $attributes = [
                'name'                => __('plugin-manager::roles.sample-user', ['role' => $this->roleName($key)]),
                'email'               => $email,
                'resource_permission' => $entry['resource_permission'],
                'default_company_id'  => $company->id,
                'is_active'           => true,
            ];

            if ($password) {
                $attributes['password'] = Hash::make($password);
            }

            if ($isNew) {
                $attributes['creator_id'] = $creatorId;

                $user = User::query()->create($attributes);
            } else {
                if ($user->trashed()) {
                    $user->restore();
                }

                $user->update($attributes);
            }

            $user->allowedCompanies()->syncWithoutDetaching([$company->id]);

            $user->syncRoles([$entry['role']]);

            $this->ensureEmployee($user, $company, $creatorId);

            $rows[] = [
                $entry['role']->getRawOriginal('name'),
                $email,
                $password ?? '(unchanged)',
            ];
        }

        $this->forgetCachedPermissions();

        $this->newLine();
        $this->info('Sample users:');
        $this->table(['Role', 'Email', 'Password'], $rows);
        $this->warn('These are sample accounts. Change their passwords or remove them before real people use the system.');
    }

    /**
     * Time off and the daily page work from the person's employee record.
     */
    protected function ensureEmployee(User $user, Company $company, ?int $creatorId): void
    {
        if (! class_exists(Employee::class) || ! Schema::hasTable('employees_employees')) {
            return;
        }

        $employee = Employee::withTrashed()->where('user_id', $user->id)->first();

        if ($employee) {
            if ($employee->trashed()) {
                $employee->restore();
            }

            return;
        }

        Employee::query()->create([
            'name'       => $user->name,
            'user_id'    => $user->id,
            'company_id' => $company->id,
            'work_email' => $user->email,
            'creator_id' => $creatorId,
            'is_active'  => true,
        ]);
    }

    protected function forgetCachedPermissions(): void
    {
        app(SpatiePermissionRegistrar::class)->forgetCachedPermissions();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
