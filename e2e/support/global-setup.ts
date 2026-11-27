import { execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { apps } from '../playwright.config';

// Fresh database per run. Apps that do not exist yet (InputRun before 11.1) are skipped.
export default async function globalSetup() {
    const env = {
        ...process.env,
        APP_ENV: 'testing',
        APP_KEY: 'base64:dUMGsI406ty2trUiu/ADquMqyTC2+f7SLPBCTKV5aJk=',
        DB_CONNECTION: 'pgsql',
        DB_HOST: process.env.DB_HOST ?? '127.0.0.1',
        DB_PORT: process.env.DB_PORT ?? '5432',
        DB_USERNAME: process.env.DB_USERNAME ?? 'postgres',
        DB_PASSWORD: process.env.DB_PASSWORD ?? 'postgres',
        PGPASSWORD: process.env.DB_PASSWORD ?? 'postgres',
    };
    for (const a of Object.values(apps)) {
        if (!existsSync(`${a.dir}/artisan`)) continue;
        const psql = (sql: string) => execFileSync('psql', ['-h', env.DB_HOST, '-p', env.DB_PORT, '-U', env.DB_USERNAME, '-d', 'postgres', '-c', sql], { env, stdio: 'pipe' });
        psql(`DROP DATABASE IF EXISTS ${a.db} WITH (FORCE)`);
        psql(`CREATE DATABASE ${a.db}`);
        // Rate-limit counters live in the file cache and workspace ids repeat across runs, so start every run clean.
        execFileSync('php', ['artisan', 'cache:clear'], { cwd: a.dir, env: { ...env, DB_DATABASE: a.db, CACHE_STORE: 'file' }, stdio: 'pipe' });
        execFileSync('php', ['artisan', 'migrate', '--force'], { cwd: a.dir, env: { ...env, DB_DATABASE: a.db }, stdio: 'pipe' });
        // MaiGida's State Rule Packs are reference data; a listing's `state` must exist in them.
        if (a.dir.endsWith('mai-gida')) execFileSync('php', ['artisan', 'db:seed', '--force'], { cwd: a.dir, env: { ...env, DB_DATABASE: a.db }, stdio: 'pipe' });
    }
}
