<?php

namespace Webkul\Account\Database\Factories;

use Closure;
use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Account\Models\PaymentTerm;
use Webkul\Security\Models\User;
use Webkul\Support\Database\Factories\Concerns\HasCompanyDefault;

class PaymentTermFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = PaymentTerm::class;

    /**
     * The after-creating hook that gives a term without lines its default line. Kept as one
     * closure so withoutDueTerms() can drop exactly this hook and no other.
     */
    protected static ?Closure $defaultDueTermHook = null;

    public function definition(): array
    {
        return [
            'sort'                => fake()->randomNumber(),
            'discount_days'       => fake()->randomElement([0, 10, 15, 30]),
            'creator_id'          => User::query()->value('id') ?? User::factory(),
            'early_pay_discount'  => fake()->boolean(),
            'name'                => fake()->sentence(3),
            'note'                => fake()->optional()->text(200),
            'display_on_invoice'  => fake()->boolean(),
            'early_discount'      => fake()->boolean(),
            'discount_percentage' => fake()->randomFloat(2, 0, 20),
            'created_at'          => now(),
            'updated_at'          => now(),
        ];
    }

    /**
     * A term made by the factory gets the line the form gives a new term (the whole amount, due
     * on the invoice date) unless lines were made for it, so invoices that use it get a due line.
     */
    public function configure(): static
    {
        return $this->afterCreating(static::defaultDueTermHook());
    }

    /**
     * A term with no due lines, for tests that build the lines themselves.
     */
    public function withoutDueTerms(): static
    {
        $hook = static::defaultDueTermHook();

        return $this->newInstance([
            'afterCreating' => $this->afterCreating
                ->reject(fn (Closure $callback): bool => $callback === $hook)
                ->values(),
        ]);
    }

    protected static function defaultDueTermHook(): Closure
    {
        return static::$defaultDueTermHook ??= static function (PaymentTerm $paymentTerm): void {
            if ($paymentTerm->dueTerms()->exists()) {
                return;
            }

            $paymentTerm->dueTerms()->create(array_merge(PaymentTerm::defaultDueTermAttributes(), [
                'creator_id' => $paymentTerm->creator_id,
            ]));
        };
    }
}
