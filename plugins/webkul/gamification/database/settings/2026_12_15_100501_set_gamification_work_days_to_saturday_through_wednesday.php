<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * The first default counted Thursday as a working day. An Iranian company works Saturday
     * to Wednesday, so a person who is off on Thursday lost a forgiven day every week. Only
     * an install that still has that first default is moved; days the owner chose are kept.
     */
    protected const OLD_DEFAULT = [6, 0, 1, 2, 3, 4];

    protected const NEW_DEFAULT = [6, 0, 1, 2, 3];

    public function up(): void
    {
        if (! $this->migrator->exists('gamification.work_days')) {
            return;
        }

        $this->migrator->update(
            'gamification.work_days',
            fn (mixed $days): mixed => $this->isSameDays($days, self::OLD_DEFAULT) ? self::NEW_DEFAULT : $days,
        );
    }

    public function down(): void
    {
        if (! $this->migrator->exists('gamification.work_days')) {
            return;
        }

        $this->migrator->update(
            'gamification.work_days',
            fn (mixed $days): mixed => $this->isSameDays($days, self::NEW_DEFAULT) ? self::OLD_DEFAULT : $days,
        );
    }

    /**
     * @param  array<int, int>  $expected
     */
    protected function isSameDays(mixed $days, array $expected): bool
    {
        if (! is_array($days)) {
            return false;
        }

        $days = array_map('intval', $days);

        sort($days);
        sort($expected);

        return $days === $expected;
    }
};
