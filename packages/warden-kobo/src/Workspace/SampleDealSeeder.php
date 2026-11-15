<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

/** Bound by each app: puts the sample deal into a new judge workspace (the package knows no app payload). */
interface SampleDealSeeder
{
    public function seed(int $workspaceId): void;
}
