import { defineConfig } from '@playwright/test';

// One server per app, each on its own wk_e2e_* database, started with 8 PHP workers so parallel requests are served in
// parallel (R16.8). The testing-only commands (wk:swap-payout, warden:testing-token) run through support/app.ts with APP_ENV=testing.
const common = {
    APP_ENV: 'local', // Livewire swaps its upload disk when the environment is 'testing', so the server runs as local
    APP_DEBUG: 'true',
    APP_KEY: 'base64:dUMGsI406ty2trUiu/ADquMqyTC2+f7SLPBCTKV5aJk=',
    DB_CONNECTION: 'pgsql',
    DB_HOST: process.env.DB_HOST ?? '127.0.0.1',
    DB_PORT: process.env.DB_PORT ?? '5432',
    DB_USERNAME: process.env.DB_USERNAME ?? 'postgres',
    DB_PASSWORD: process.env.DB_PASSWORD ?? 'postgres',
    SESSION_DRIVER: 'cookie', // EDGE-R4: the cookie driver, as in production
    SESSION_ENCRYPT: 'true',
    CACHE_STORE: 'file',
    QUEUE_CONNECTION: 'sync',
    JUDGE_ACCESS_CODE: 'e2e-access-code',
    JUDGE_ACCESS_UNTIL: '2099-01-01T00:00:00Z',
    // The app allows 10 member sign-ups an hour per IP (MemberSignup). Every spec comes from 127.0.0.1 and the suite signs up
    // about 20 members in InputRun, so the 11th attempt (the dark member walks) was refused. The limit is a product rule with its
    // own package test; the suite lifts it for the test servers. Set the variable to a small number to see the failure again.
    MEMBER_SIGNUPS_PER_HOUR_PER_IP: process.env.MEMBER_SIGNUPS_PER_HOUR_PER_IP ?? '1000',
    PHP_CLI_SERVER_WORKERS: '8',
};

// InputRun's agent talks to the mock chat-completions server of support/mock-agent.mjs; three requests an hour per judge.
const agentPort = Number(process.env.WK_E2E_AGENT_PORT ?? 8190); // override beside WK_E2E_PORT so two builders never share the mock agent
const agentEnv = {
    AGENT_API_KEY: 'e2e-key', AGENT_API_URL: `http://127.0.0.1:${agentPort}/v1/chat/completions`, AGENT_MODEL: 'mock-model',
    AGENT_PER_WORKSPACE_PER_HOUR: '3', AGENT_DAILY_CEILING: '500',
};

// The database prefix and the first port can be overridden (WK_E2E_PREFIX, WK_E2E_PORT) so two builders never share a database or a server.
const prefix = process.env.WK_E2E_PREFIX ?? 'wk_e2e';
const port = Number(process.env.WK_E2E_PORT ?? 8101);

export const apps = {
    'waybill-safe': { dir: '../waybill-safe', port, db: `${prefix}_waybill_safe`, ability: 'mcp:waybill-safe' },
    'input-run': { dir: '../input-run', port: port + 1, db: `${prefix}_input_run`, ability: 'mcp:input-run' },
    'mai-gida': { dir: '../mai-gida', port: port + 2, db: `${prefix}_mai_gida`, ability: 'mcp:mai-gida' },
} as const;

export default defineConfig({
    testDir: './specs',
    testMatch: '**/*.spec.ts',
    timeout: 60_000,
    workers: 1,
    reporter: [['list']],
    globalSetup: './support/global-setup.ts',
    projects: Object.entries(apps).map(([name, a]) => ({
        name,
        testMatch: `**/*-${name}.spec.ts`,
        use: { baseURL: `http://127.0.0.1:${a.port}` },
    })),
    webServer: [{ command: 'node support/mock-agent.mjs', env: { MOCK_AGENT_PORT: String(agentPort) }, url: `http://127.0.0.1:${agentPort}/`, reuseExistingServer: false, timeout: 20_000 }, ...Object.entries(apps).map(([name, a]) => ({
        // PHP's own server with Laravel's router, run from public/ (what `php artisan serve` starts as its child). Without the artisan
        // parent no pipe can break: when that parent was killed mid-run, every worker printed a "Broken pipe" notice above each page.
        command: `php -S 127.0.0.1:${a.port} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        cwd: `${a.dir}/public`,
        stderr: 'ignore' as const, // php -S writes one access line per request to stderr; artisan serve kept them off the report too
        url: `http://127.0.0.1:${a.port}/up`,
        reuseExistingServer: false,
        timeout: 60_000,
        env: { ...common, ...(name === 'input-run' ? agentEnv : {}), ...(name === 'mai-gida' ? { PAYSTACK_WEBHOOK_SECRET: 'e2e-paystack-secret' } : {}), DB_DATABASE: a.db, MCP_SELF_URL: `http://127.0.0.1:${a.port}` },
    }))],
});
