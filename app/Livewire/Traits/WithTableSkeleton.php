<?php

namespace App\Livewire\Traits;

trait WithTableSkeleton
{
    /**
     * Placeholder view untuk skeleton loading otomatis saat komponen Livewire di-load secara lazy.
     */
    public function placeholder()
    {
        return view('components.skeleton.table');
    }

    /**
     * Pastikan nilai perPage dari request Livewire selalu berada dalam whitelist aman.
     */
    public function hydrateWithTableSkeleton(): void
    {
        if (property_exists($this, 'perPage')) {
            $this->normalizedPerPage();
        }
    }

    public function updatedPerPage(): void
    {
        if (property_exists($this, 'perPage')) {
            $this->normalizedPerPage();
        }
    }

    protected function normalizedPerPage(array $allowed = [10, 25, 50, 100, 250, 500], int $default = 10): int
    {
        $value = (int) ($this->perPage ?? $default);

        if (! in_array($value, $allowed, true)) {
            $value = $default;
        }

        if (property_exists($this, 'perPage')) {
            $this->perPage = $value;
        }

        return $value;
    }
}
