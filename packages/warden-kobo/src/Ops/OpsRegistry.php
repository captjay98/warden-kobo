<?php

declare(strict_types=1);

namespace WardenKobo\Ops;

/** What an app has registered: one profile and any number of module tabs. Apps call this from their service provider's boot(). */
final class OpsRegistry
{
    private ?OpsProfile $profile = null;

    /** @var array<string, OpsModule> */
    private array $modules = [];

    public function useProfile(OpsProfile $profile): void
    {
        $this->profile = $profile;
    }

    public function profile(): OpsProfile
    {
        return $this->profile ??= new OpsProfile();
    }

    public function register(OpsModule $module): void
    {
        $this->modules[$module->key()] = $module;
    }

    public function module(string $key): ?OpsModule
    {
        return $this->modules[$key] ?? null;
    }

    /** @return list<OpsModule> */
    public function modules(): array
    {
        $all = array_values($this->modules);
        usort($all, fn (OpsModule $a, OpsModule $b): int => [$a->order(), $a->key()] <=> [$b->order(), $b->key()]);

        return $all;
    }
}
