# Traceability: requirements to evidence

Generated 18 Nov 2026 for task 14.4 by scanning the tests for `R<n>.<m>` citations and adding the hand-made mapping for the criteria whose tests cite a task instead. Every row lists up to three tests (paths from the repo root) or a recorded manual or owner check. The first half of 14.4 (task level) is in `docs/traceability-tasks.md`. A test that cites a criterion was written for it; this table does not claim it covers every clause of long criteria, only that the named evidence is where that criterion is exercised. Red-first and mutation proofs are in the task commits.

| Criterion | Evidence | Manual evidence |
|---|---|---|
| R1.1 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php` |  |
| R1.2 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php`<br>`packages/warden-kobo/tests/Arch/BoundaryTest.php` |  |
| R1.3 | `input-run/tests/Feature/ThemeAndLayoutTest.php`<br>`waybill-safe/tests/Feature/ThemeAndLayoutTest.php` |  |
| R1.4 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php` |  |
| R1.5 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php` |  |
| R2.1 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php` |  |
| R2.2 | `input-run/tests/Feature/DatabaseDriverTest.php`<br>`input-run/tests/Unit/PgsqlGuardTest.php`<br>`input-run/tests/pgsql-guard.php` (+6 more) |  |
| R2.3 | `input-run/tests/Unit/PropertySmokeTest.php`<br>`packages/warden-kobo/tests/Unit/PropertySmokeTest.php`<br>`waybill-safe/tests/Unit/PropertySmokeTest.php` |  |
| R2.4 | `packages/warden-kobo/tests/Feature/McpFoundationTest.php` |  |
| R2.5 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php` |  |
| R3.1 | `packages/warden-kobo/tests/Arch/BoundaryTest.php`<br>`packages/warden-kobo/tests/Fixtures/lang/en/outcomes.php` |  |
| R3.2 | `input-run/tests/Feature/CatalogSeedTest.php`<br>`input-run/tests/Feature/ConsoleTest.php`<br>`waybill-safe/tests/Feature/ConsoleTest.php` (+1 more) |  |
| R3.3 | `waybill-safe/tests/Feature/RolesAndConfigTest.php` |  |
| R4.1 | `packages/warden-kobo/tests/Arch/BoundaryTest.php`<br>`packages/warden-kobo/tests/Unit/Money/MoneyTest.php`<br>`packages/warden-kobo/tests/Feature/MigrationsTest.php` |  |
| R4.2 | `packages/warden-kobo/tests/Feature/AppendOnlyTriggersTest.php`<br>`packages/warden-kobo/tests/Feature/LedgerPropertiesTest.php` |  |
| R4.3 | `packages/warden-kobo/tests/Feature/AppendOnlyTriggersTest.php` |  |
| R4.4 | `packages/warden-kobo/tests/Feature/HoldOperationsTest.php` |  |
| R4.5 | `packages/warden-kobo/tests/Feature/EscrowPropertiesTest.php` |  |
| R4.6 | `packages/warden-kobo/tests/Feature/HoldOperationsTest.php` |  |
| R4.7 | `packages/warden-kobo/tests/Feature/KoboRunTest.php`<br>`packages/warden-kobo/tests/Feature/LedgerPropertiesTest.php` |  |
| R4.8 | `packages/warden-kobo/tests/Unit/Escrow/PayoutPlannerTest.php`<br>`packages/warden-kobo/tests/Unit/Money/FeeTest.php` |  |
| R4.9 | `packages/warden-kobo/tests/Feature/KoboRunTest.php`<br>`packages/warden-kobo/tests/Concurrency/ConcurrencyTest.php` |  |
| R4.10 | `packages/warden-kobo/tests/Unit/Money/NairaFormatterTest.php`<br>`packages/warden-kobo/tests/Unit/Money/MoneyTest.php` |  |
| R5.1 | `packages/warden-kobo/tests/Unit/Warden/CanonicalTest.php`<br>`packages/warden-kobo/tests/Feature/WardenDraftTest.php` |  |
| R5.2 | `packages/warden-kobo/tests/Feature/DraftLifecycleTest.php`<br>`waybill-safe/tests/Feature/DealApprovalTest.php` |  |
| R5.3 | `input-run/tests/Feature/MemberPayoutSwapTest.php`<br>`waybill-safe/tests/Feature/MemberPayoutSwapTest.php` |  |
| R5.4 | `input-run/tests/Feature/LiveConditionsTest.php`<br>`packages/warden-kobo/tests/Feature/WardenExecuteTest.php` |  |
| R5.5 | `packages/warden-kobo/tests/Feature/BreakItTest.php` |  |
| R5.6 | `packages/warden-kobo/tests/Arch/BoundaryTest.php`<br>`packages/warden-kobo/tests/Arch/PartyBoundaryTest.php` |  |
| R5.7 | `packages/warden-kobo/tests/Feature/DeadlineSweeperTest.php` |  |
| R6.1 | `input-run/tests/Feature/FarmerFlowTest.php`<br>`packages/warden-kobo/tests/Feature/EscrowApplyTest.php`<br>`packages/warden-kobo/tests/Unit/Escrow/TransitionTableTest.php` (+1 more) |  |
| R6.2 | `packages/warden-kobo/tests/Feature/SmsTest.php` | `docs/walkthrough-14.3.md` |
| R6.3 | `packages/warden-kobo/tests/Unit/Escrow/PayoutPlannerTest.php` |  |
| R6.4 | `packages/warden-kobo/tests/Unit/Escrow/PayoutPlannerTest.php` |  |
| R6.5 | `input-run/tests/Feature/FarmerFlowTest.php`<br>`waybill-safe/tests/Feature/EndToEndPathsTest.php` |  |
| R6.6 | `packages/warden-kobo/tests/Feature/EscrowApplyTest.php`<br>`packages/warden-kobo/tests/Feature/EscrowPropertiesTest.php` |  |
| R6.7 | `packages/warden-kobo/tests/Feature/EscrowApplyTest.php` |  |
| R6.8 | `e2e/mcp-input-run.spec.ts`<br>`e2e/mcp-waybill-safe.spec.ts`<br>`packages/warden-kobo/tests/Feature/BreakItTest.php` (+2 more) |  |
| R6.9 | `packages/warden-kobo/tests/Feature/EscrowApplyTest.php` |  |
| R7.1 | `packages/warden-kobo/tests/Feature/CodesTest.php` |  |
| R7.2 | `packages/warden-kobo/tests/Feature/CodesTest.php` |  |
| R7.3 | `packages/warden-kobo/tests/Feature/CodesTest.php` |  |
| R7.4 | `e2e/codes-note-input-run.spec.ts`<br>`e2e/codes-note-waybill-safe.spec.ts`<br>`packages/warden-kobo/tests/Feature/CodeRevealTest.php` (+2 more) |  |
| R8.1 | `packages/warden-kobo/tests/Feature/EscrowResolveTest.php` |  |
| R8.2 | `packages/warden-kobo/tests/Feature/EscrowResolveTest.php` |  |
| R8.3 | `packages/warden-kobo/tests/Feature/EscrowPropertiesTest.php`<br>`packages/warden-kobo/tests/Feature/EscrowResolveTest.php` |  |
| R8.4 | `packages/warden-kobo/tests/Feature/EscrowResolveTest.php` |  |
| R8.5 | `packages/warden-kobo/tests/Feature/EscrowResolveTest.php` |  |
| R8.6 | `packages/warden-kobo/tests/Feature/EscrowPropertiesTest.php`<br>`packages/warden-kobo/tests/Feature/EscrowResolveTest.php`<br>`waybill-safe/tests/Feature/MemberPayoutSwapTest.php` |  |
| R9.1 | `packages/warden-kobo/tests/Arch/NoDirectNowTest.php`<br>`packages/warden-kobo/tests/Unit/Clock/FakeClockTest.php` |  |
| R9.2 | `packages/warden-kobo/tests/Feature/DeadlineSweeperTest.php`<br>`packages/warden-kobo/tests/Feature/SweepOnReadTest.php` |  |
| R9.3 | `packages/warden-kobo/tests/Feature/DeadlineSweeperTest.php` |  |
| R9.4 | `packages/warden-kobo/tests/Feature/WorkspaceTest.php` |  |
| R10.1 | `packages/warden-kobo/tests/Unit/Processor/SandboxProcessorTest.php` |  |
| R10.2 | `packages/warden-kobo/tests/Feature/SandboxWebhookTest.php` |  |
| R10.3 | `packages/warden-kobo/tests/Feature/BreakItTest.php` |  |
| R11.1 | `packages/warden-kobo/tests/Feature/EscrowPropertiesTest.php` |  |
| R11.2 | `packages/warden-kobo/tests/Feature/LedgerPropertiesTest.php` |  |
| R11.3 | `packages/warden-kobo/tests/Feature/WardenTamperPropertyTest.php` |  |
| R11.4 | `packages/warden-kobo/tests/Feature/EscrowPropertiesTest.php` |  |
| R11.5 | `packages/warden-kobo/tests/Concurrency/ConcurrencyTest.php` |  |
| R11.6 | `input-run/tests/Unit/PropertySmokeTest.php`<br>`packages/warden-kobo/tests/Unit/PropertySmokeTest.php`<br>`waybill-safe/tests/Unit/PropertySmokeTest.php` |  |
| R11.7 | `packages/warden-kobo/tests/Feature/DeadlineSweeperTest.php`<br>`packages/warden-kobo/tests/Feature/SweepOnReadTest.php` |  |
| R11.8 | `packages/warden-kobo/tests/Feature/EscrowApplyTest.php`<br>`packages/warden-kobo/tests/Feature/EscrowPropertiesTest.php` |  |
| R12.1 | `.kiro/hooks/tests/ready.php` |  |
| R12.2 | `.kiro/hooks/tests/ready.php`<br>`packages/warden-kobo/tests/Arch/BoundaryTest.php`<br>`packages/warden-kobo/tests/Arch/NoAppAuthTest.php` (+1 more) |  |
| R12.3 | `.kiro/hooks/tests/ready.php` |  |
| R12.4 | `.kiro/hooks/tests/run.php` |  |
| R12.5 | `.kiro/hooks/tests/ready.php` |  |
| R13.1 | `.kiro/hooks/tests/ready.php` |  |
| R13.2 | MANUAL: .kiro/specs/warden-kobo/design.md and tasks.md (sections per part; structure is a property of the documents) |  |
| R13.3 | `packages/warden-kobo/tests/Feature/StdioMcpServerTest.php` |  |
| R13.4 | `packages/warden-kobo/tests/Feature/StdioMcpServerTest.php` |  |
| R14.1 | `waybill-safe/tests/Feature/CreateDealTest.php`<br>`waybill-safe/tests/Feature/MemberDealsTest.php` |  |
| R14.2 | `waybill-safe/tests/Feature/DealApprovalTest.php` |  |
| R14.3 | `input-run/tests/Feature/ProofStorageTest.php`<br>`packages/warden-kobo/tests/Feature/ProofDiskTest.php`<br>`waybill-safe/tests/Feature/DispatchProofTest.php` (+1 more) |  |
| R14.4 | `waybill-safe/tests/Feature/ArrivalAndCodesTest.php` |  |
| R14.5 | `waybill-safe/tests/Feature/ReturnFeeRuleTest.php` | `docs/ui/shots/REVIEW.md` |
| R14.6 | `waybill-safe/tests/Feature/RolesAndConfigTest.php` |  |
| R15.1 | `input-run/tests/Feature/AgentChatTest.php`<br>`input-run/tests/Feature/AgentTest.php`<br>`input-run/tests/Feature/BedrockAgentClientTest.php` (+1 more) |  |
| R15.2 | `input-run/tests/Feature/AgentTest.php`<br>`input-run/tests/Feature/CatalogSeedTest.php`<br>`input-run/tests/Feature/McpOrderToolsTest.php` |  |
| R15.3 | `input-run/tests/Feature/FarmerFlowTest.php` |  |
| R15.4 | `input-run/tests/Feature/LiveConditionsTest.php`<br>`input-run/tests/Feature/MemberPayoutSwapTest.php`<br>`input-run/tests/Feature/PaymentBlockedScreenTest.php` |  |
| R15.8 | `input-run/tests/Feature/AgentTest.php`<br>`input-run/tests/Feature/McpServerSecurityTest.php` |  |
| R15.5 | `input-run/tests/Feature/AgentChatTest.php`<br>`input-run/tests/Feature/AgentTest.php`<br>`input-run/tests/Feature/BedrockAgentClientTest.php` (+1 more) |  |
| R15.6 | `input-run/tests/Feature/AgentChatTest.php`<br>`input-run/tests/Feature/BedrockAgentClientTest.php` |  |
| R15.7 | `input-run/tests/Feature/McpOrderToolsTest.php` |  |
| R16.1 | `input-run/tests/Feature/SampleDealTest.php`<br>`packages/warden-kobo/tests/Feature/OwnerCommandTest.php`<br>`packages/warden-kobo/tests/Feature/WorkspaceTest.php` (+2 more) |  |
| R16.2 | `e2e/console-input-run.spec.ts`<br>`e2e/console-waybill-safe.spec.ts`<br>`input-run/tests/Feature/ConsoleTest.php` (+2 more) |  |
| R16.3 | `input-run/tests/Feature/ConsoleTest.php`<br>`waybill-safe/tests/Feature/ConsoleTest.php` |  |
| R16.4 | `packages/warden-kobo/tests/Feature/SmsTest.php` |  |
| R16.5 | `packages/warden-kobo/tests/Feature/ConsoleTest.php` |  |
| R16.6 | `e2e/breakit-input-run.spec.ts`<br>`e2e/breakit-waybill-safe.spec.ts`<br>`input-run/tests/Feature/BreakItTest.php` (+4 more) |  |
| R16.7 | `packages/warden-kobo/tests/Feature/ConsoleTest.php` |  |
| R16.8 | `e2e/playwright.config.ts`<br>`packages/warden-kobo/tests/Feature/JudgeSignupTest.php` |  |
| R16.9 | `packages/warden-kobo/tests/Feature/JudgeSignupTest.php` |  |
| R16.10 | `packages/warden-kobo/tests/Feature/JudgeSignupTest.php` |  |
| R16.11 | `input-run/tests/Feature/SampleDealTest.php`<br>`packages/warden-kobo/tests/Feature/JudgeSignupTest.php`<br>`waybill-safe/tests/Feature/SampleDealTest.php` |  |
| R16.12 | `e2e/console-input-run.spec.ts`<br>`e2e/console-waybill-safe.spec.ts` |  |
| R17.1 | `input-run/tests/Feature/ThemeAndLayoutTest.php`<br>`packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php`<br>`waybill-safe/tests/Feature/ThemeAndLayoutTest.php` |  |
| R17.2 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php` |  |
| R17.3 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php` |  |
| R17.4 | `input-run/tests/Feature/CatalogSeedTest.php`<br>`input-run/tests/Feature/McpServerTest.php` |  |
| R17.5 | `packages/warden-kobo/tests/Arch/RepoDeliverablesTest.php`<br>`waybill-safe/tests/Feature/ApprovalRefusesBearerTest.php`<br>`input-run/tests/Feature/ApprovalRefusesBearerTest.php` |  |
| R18.1 | `input-run/tests/Feature/Deploy/NoRuntimeWritesTest.php`<br>`input-run/tests/Feature/Deploy/ServerlessConfigTest.php`<br>`packages/warden-kobo/tests/Unit/Deploy/ServerlessLintTest.php` (+2 more) |  |
| R18.2 | OWNER: demo video (task 15.5), not yet recorded |  |
| R18.3 | MANUAL: docs/kiro-writeup.md (task 15.6) |  |
| R18.4 | MANUAL: docs/devpost-testing.md (task 15.7; the access code goes in the private field) |  |
| R18.5 | `e2e/live/waking-waybill.live.ts`<br>`e2e/live/waking.live.ts`<br>`e2e/waking-input-run.spec.ts` (+7 more) |  |
| R19.1 | `.kiro/hooks/tests/ready.php`<br>`e2e/marketing-input-run.spec.ts`<br>`e2e/marketing-waybill-safe.spec.ts` (+5 more) | `docs/ui/shots/REVIEW.md` |
| R19.2 | `input-run/tests/Feature/ThemeAndLayoutTest.php`<br>`waybill-safe/tests/Feature/ThemeAndLayoutTest.php` |  |
| R19.3 | `packages/warden-kobo/tests/Feature/ConsoleTest.php`<br>`waybill-safe/tests/Feature/ConsoleTest.php`<br>`input-run/tests/Feature/ConsoleTest.php`<br>`e2e/gate-console-waybill-safe.spec.ts`<br>`e2e/gate-console-input-run.spec.ts` |  |
| R19.4 | `packages/warden-kobo/tests/Unit/Ui/FingerprintComponentTest.php`<br>`waybill-safe/tests/Feature/DealApprovalTest.php`<br>`input-run/tests/Feature/ApprovalAccessTest.php` |  |
| R19.5 | `e2e/codes-note-input-run.spec.ts`<br>`e2e/codes-note-waybill-safe.spec.ts`<br>`input-run/tests/Feature/PaymentBlockedScreenTest.php` (+3 more) | `docs/walkthrough-14.3.md` |
| R19.6 | `input-run/tests/Feature/McpPlainWordsTest.php`<br>`input-run/tests/Feature/PlainWordsAndNextStepTest.php`<br>`packages/warden-kobo/tests/Feature/OutcomeExplainerTest.php` (+5 more) |  |
| R19.6a | `packages/warden-kobo/tests/Arch/NairaInputSourceTest.php` |  |
| R19.6b | `e2e/codes-note-input-run.spec.ts`<br>`e2e/codes-note-waybill-safe.spec.ts`<br>`packages/warden-kobo/tests/Feature/ConsoleTest.php` |  |
| R19.7 | `input-run/tests/Feature/ThemeAndLayoutTest.php`<br>`packages/warden-kobo/tests/Feature/IconsTest.php`<br>`waybill-safe/tests/Feature/ThemeAndLayoutTest.php` |  |
| R19.8 | `input-run/tests/Feature/PaymentBlockedScreenTest.php`<br>`input-run/tests/Feature/PlainWordsAndNextStepTest.php`<br>`packages/warden-kobo/tests/Arch/NextStepTest.php` (+2 more) |  |
| R19.9 | `input-run/tests/Feature/ThemeAndLayoutTest.php`<br>`packages/warden-kobo/tests/Unit/Ui/UiChecksTest.php`<br>`waybill-safe/tests/Feature/ThemeAndLayoutTest.php` |  |
| R19.10 | `e2e/live/waybill-members.live.ts`<br>`e2e/live/waybill-sweep.live.ts`<br>`e2e/members-input-run.spec.ts` (+3 more) |  |
| R19.11 | `e2e/live/waybill-members.live.ts`<br>`e2e/live/waybill-sweep.live.ts`<br>`e2e/members-input-run.spec.ts` (+11 more) |  |
| R20.1 | `input-run/tests/Feature/ApprovalAccessTest.php`<br>`input-run/tests/Feature/ApprovalRefusesBearerTest.php`<br>`packages/warden-kobo/tests/Feature/DraftLifecycleTest.php` |  |
| R20.2 | `packages/warden-kobo/tests/Arch/McpDraftOnlyTest.php`<br>`packages/warden-kobo/tests/Feature/McpRegisteredToolsTest.php`<br>`.kiro/hooks/tests/run.php` |  |
| R20.3 | `packages/warden-kobo/tests/Feature/McpFoundationTest.php` |  |
| R20.4 | `packages/warden-kobo/tests/Arch/McpDraftOnlyTest.php`<br>`packages/warden-kobo/tests/Feature/McpRegisteredToolsTest.php`<br>`.kiro/hooks/tests/run.php` |  |
| R20.5 | `waybill-safe/tests/Feature/McpDealToolsTest.php` |  |
| R20.6 | `waybill-safe/tests/Feature/McpDealToolsTest.php` |  |
| R20.7 | `packages/warden-kobo/tests/Unit/Mcp/KitBaseTest.php`<br>`packages/warden-kobo/tests/Feature/McpFoundationTest.php` |  |
| R20.8 | `input-run/tests/Feature/McpServerSecurityTest.php`<br>`input-run/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/LedgerVerifierTest.php` (+3 more) |  |
| R20.9 | `packages/warden-kobo/tests/Feature/LedgerVerifierTest.php` |  |
| R20.10 | `packages/warden-kobo/tests/Feature/OutcomeExplainerTest.php`<br>`waybill-safe/tests/Feature/McpDealMoreToolsTest.php` |  |
| R20.11 | `packages/warden-kobo/tests/Feature/DealRulesTest.php` |  |
| R20.12 | `packages/warden-kobo/tests/Feature/StdioMcpServerTest.php` |  |
| R20.13 | `input-run/tests/Feature/McpServerSecurityTest.php`<br>`packages/warden-kobo/tests/Feature/ConnectAiTest.php`<br>`packages/warden-kobo/tests/Feature/McpFoundationTest.php` (+2 more) |  |
| R20.14 | `input-run/tests/Feature/McpServerSecurityTest.php`<br>`packages/warden-kobo/tests/Feature/DraftLifecycleTest.php`<br>`packages/warden-kobo/tests/Feature/McpPipelineTest.php` (+1 more) |  |
| R20.15 | `input-run/tests/Feature/Deploy/ServerlessConfigTest.php`<br>`input-run/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/McpPipelineTest.php` (+3 more) |  |
| R20.16 | `packages/warden-kobo/tests/Feature/McpAuditTest.php`<br>`waybill-safe/tests/Feature/McpServerSecurityTest.php` |  |
| R20.17 | `e2e/mcp-input-run.spec.ts`<br>`input-run/tests/Feature/McpOrderToolsTest.php`<br>`input-run/tests/Feature/McpPlainWordsTest.php` (+4 more) |  |
| R20.18 | `input-run/tests/Feature/AgentTest.php`<br>`input-run/tests/Feature/McpOrderToolsTest.php`<br>`input-run/tests/Feature/McpPlainWordsTest.php` (+6 more) |  |
| R20.19 | `e2e/mcp-waybill-safe.spec.ts`<br>`waybill-safe/tests/Feature/CreateDealTest.php`<br>`waybill-safe/tests/Feature/McpDealMoreToolsTest.php` (+5 more) |  |
| R20.20 | `input-run/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/AiActivityTest.php`<br>`packages/warden-kobo/tests/Feature/ConnectAiTest.php` (+2 more) |  |
| R20.21 | `input-run/tests/Feature/HostileAgentTest.php`<br>`packages/warden-kobo/tests/Arch/NaiveMcpTest.php`<br>`waybill-safe/tests/Feature/HostileAgentTest.php` |  |
| R20.22 | `.kiro/hooks/tests/ready.php`<br>`packages/warden-kobo/tests/Unit/Mcp/McpSettingsTest.php` |  |
| R20.23 | MANUAL: README "Connect your own AI" section; OWNER: the video shows a real MCP session (15.5) |  |
| R20.24 | `packages/warden-kobo/tests/Feature/ConnectAiTest.php` |  |
| R20.25 | `e2e/mcp-input-run.spec.ts`<br>`input-run/tests/Feature/ApprovalAccessTest.php`<br>`input-run/tests/Feature/ApprovalRefusesBearerTest.php` (+3 more) |  |
| R21.1 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R21.2 | `packages/warden-kobo/tests/Feature/Accounts/PhoneNumberTest.php` |  |
| R21.3 | `packages/warden-kobo/tests/Feature/Accounts/PhoneNumberTest.php` |  |
| R21.4 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R21.5 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R21.6 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R21.7 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R21.8 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R21.9 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R21.10 | `input-run/tests/Feature/MemberPayoutSwapTest.php`<br>`packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php`<br>`waybill-safe/tests/Feature/MemberPayoutSwapTest.php` |  |
| R21.11 | `packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php`<br>`waybill-safe/tests/Feature/MemberPayoutSwapTest.php` |  |
| R21.12 | `packages/warden-kobo/tests/Feature/AccountComponentsTest.php`<br>`packages/warden-kobo/tests/Feature/Accounts/MemberAccountsTest.php` |  |
| R22.1 | `packages/warden-kobo/tests/Feature/Parties/PartiesTest.php` |  |
| R22.2 | `packages/warden-kobo/tests/Arch/PartyBoundaryTest.php`<br>`packages/warden-kobo/tests/Feature/Parties/PartyGateTest.php` |  |
| R22.3 | `packages/warden-kobo/tests/Feature/Parties/PartyGateTest.php` |  |
| R22.4 | `packages/warden-kobo/tests/Feature/Parties/PartyGateTest.php` |  |
| R22.5 | `input-run/tests/Feature/MemberConfigTest.php`<br>`input-run/tests/Feature/MemberRolesTest.php`<br>`packages/warden-kobo/tests/Feature/Console/OwnerGrantCommandsTest.php` (+3 more) |  |
| R22.6 | `packages/warden-kobo/tests/Feature/Parties/PartiesTest.php` |  |
| R22.7 | `packages/warden-kobo/tests/Feature/Parties/PartiesTest.php` |  |
| R22.8 | `packages/warden-kobo/tests/Feature/Parties/PartiesTest.php` |  |
| R22.9 | `packages/warden-kobo/tests/Feature/Parties/PartyGateTest.php` |  |
| R22.10 | `packages/warden-kobo/tests/Feature/Parties/PartyGateTest.php` |  |
| R22.11 | `packages/warden-kobo/tests/Feature/Parties/PartyGateTest.php` |  |
| R22.12 | `waybill-safe/tests/Feature/RolesAndConfigTest.php`<br>`waybill-safe/tests/Feature/MemberRolesTest.php`<br>`input-run/tests/Feature/MemberRolesTest.php` |  |
| R22.13 | `input-run/tests/Feature/MemberOrdersTest.php` |  |
| R23.1 | `packages/warden-kobo/tests/Feature/Invites/InvitesTest.php` |  |
| R23.2 | `packages/warden-kobo/tests/Feature/Invites/InvitesTest.php`<br>`waybill-safe/tests/Feature/MemberDealsTest.php`<br>`input-run/tests/Feature/MemberOrdersTest.php` |  |
| R23.3 | `packages/warden-kobo/tests/Feature/Invites/InvitesTest.php` |  |
| R23.4 | `packages/warden-kobo/tests/Feature/Invites/InvitesTest.php`<br>`packages/warden-kobo/tests/Concurrency/ClaimRaceTest.php` |  |
| R23.5 | `packages/warden-kobo/tests/Arch/PartyBoundaryTest.php`<br>`packages/warden-kobo/tests/Feature/Parties/PartyRouteMatrixTest.php` |  |
| R23.6 | `packages/warden-kobo/tests/Concurrency/ClaimRaceTest.php` |  |
| R23.7 | `packages/warden-kobo/tests/Feature/Invites/InvitesTest.php` |  |
| R23.8 | `packages/warden-kobo/tests/Feature/Invites/InvitesTest.php` |  |
| R23.9 | `input-run/tests/Feature/MemberOrdersTest.php`<br>`input-run/tests/Feature/MemberRolesTest.php`<br>`waybill-safe/tests/Feature/MemberDealsTest.php` |  |
| R23.10 | `packages/warden-kobo/tests/Feature/Invites/InvitesTest.php`<br>`packages/warden-kobo/tests/Feature/McpAuditTest.php`<br>`packages/warden-kobo/tests/Feature/CodeRevealTest.php` |  |
| R24.1 | `packages/warden-kobo/tests/Feature/Inbox/InboxTest.php` |  |
| R24.2 | `packages/warden-kobo/tests/Feature/Inbox/InboxTest.php`<br>`packages/warden-kobo/tests/Feature/SmsTest.php` |  |
| R24.3 | `packages/warden-kobo/tests/Feature/Inbox/InboxTest.php` |  |
| R24.4 | `packages/warden-kobo/tests/Feature/Inbox/InboxTest.php`<br>`packages/warden-kobo/tests/Feature/SmsTest.php` |  |
| R24.5 | `packages/warden-kobo/tests/Feature/Inbox/InboxTest.php`<br>`packages/warden-kobo/tests/Feature/CodeRevealTest.php` |  |
| R24.6 | `packages/warden-kobo/tests/Feature/Inbox/InboxTest.php` |  |
| R25.1 | `packages/warden-kobo/tests/Feature/Deals/MyDealsTest.php`<br>`waybill-safe/tests/Feature/MemberDealsTest.php`<br>`input-run/tests/Feature/MemberOrdersTest.php` |  |
| R25.2 | `packages/warden-kobo/tests/Feature/Deals/MyDealsTest.php` |  |
| R25.3 | `packages/warden-kobo/tests/Feature/Deals/MyDealsTest.php` |  |
| R25.4 | `packages/warden-kobo/tests/Feature/Deals/MyDealsTest.php`<br>`waybill-safe/tests/Feature/PartyMatrixTest.php`<br>`input-run/tests/Feature/PartyMatrixTest.php` |  |
| R25.5 | `packages/warden-kobo/tests/Feature/Deals/MyDealsTest.php` |  |
| R25.6 | `packages/warden-kobo/tests/Feature/Deals/MyDealsTest.php` |  |
| R26.1 | `waybill-safe/tests/Feature/MarketingLandingTest.php`<br>`input-run/tests/Feature/MarketingLandingTest.php` |  |
| R26.2 | `waybill-safe/tests/Feature/MemberPagesTest.php`<br>`input-run/tests/Feature/MemberPagesTest.php` |  |
| R26.3 | `waybill-safe/tests/Feature/MarketingLandingTest.php`<br>`input-run/tests/Feature/MarketingLandingTest.php`<br>`packages/warden-kobo/tests/Arch/BoundaryTest.php` |  |
| R26.4 | `packages/warden-kobo/tests/Feature/Workspace/LiveWorkspaceTest.php` |  |
| R26.5 | `packages/warden-kobo/tests/Feature/Workspace/LiveWorkspaceTest.php` |  |
| R26.6 | `input-run/tests/Feature/MemberAgentTest.php`<br>`packages/warden-kobo/tests/Feature/Workspace/LiveWorkspaceTest.php` |  |
| R26.7 | MANUAL: docs/devpost-testing.md (15.7)<br>`e2e/live/waybill-members.live.ts`<br>`e2e/memberwalk-waybill-safe.spec.ts`<br>`e2e/memberwalk-input-run.spec.ts` |  |
| R26.8 | `waybill-safe/tests/Feature/MarketingLandingTest.php`<br>`input-run/tests/Feature/MarketingLandingTest.php`<br>`waybill-safe/tests/Feature/ThemeAndLayoutTest.php`<br>`input-run/tests/Feature/ThemeAndLayoutTest.php` |  |
| R26.9 | `packages/warden-kobo/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/Workspace/LiveWorkspaceTest.php` |  |
| R27.1 | `input-run/tests/Feature/SweepOnReadRoutesTest.php`<br>`packages/warden-kobo/tests/Concurrency/worker.php`<br>`waybill-safe/tests/Feature/SweepOnReadRoutesTest.php` |  |
| R27.2 | `packages/warden-kobo/tests/Concurrency/worker.php`<br>`packages/warden-kobo/tests/Feature/SweepOnReadTest.php` |  |
| R27.3 | `packages/warden-kobo/tests/Feature/SweepOnReadTest.php` |  |
| R27.4 | `input-run/tests/Feature/SweepOnReadRoutesTest.php`<br>`waybill-safe/tests/Feature/SweepOnReadRoutesTest.php` |  |
| R27.5 | `packages/warden-kobo/tests/Feature/SweepOnReadTest.php` |  |
| R27.6 | `packages/warden-kobo/tests/Feature/SweepOnReadTest.php` |  |
| R27.7 | `packages/warden-kobo/tests/Concurrency/ConcurrencyTest.php`<br>`packages/warden-kobo/tests/Concurrency/worker.php` |  |
| R28.1 | `input-run/tests/Feature/Deploy/ServerlessConfigTest.php`<br>`packages/warden-kobo/tests/Unit/Deploy/ServerlessLintTest.php`<br>`waybill-safe/tests/Feature/Deploy/ServerlessConfigTest.php` |  |
| R28.2 | `input-run/tests/Feature/Deploy/AwsSdkTrimTest.php`<br>`input-run/tests/Feature/Deploy/BuildTest.php`<br>`input-run/tests/Feature/Deploy/DeployEnvironmentTest.php` (+6 more) |  |
| R28.3 | `e2e/live/waybill-safe.live.ts`<br>`input-run/tests/Feature/ProofStorageTest.php`<br>`packages/warden-kobo/tests/Feature/ProofDiskTest.php` (+1 more) |  |
| R28.4 | `e2e/live/support.ts`<br>`input-run/tests/Feature/ProofStorageTest.php`<br>`waybill-safe/tests/Feature/ProofStorageTest.php` |  |
| R28.5 | `packages/warden-kobo/tests/Unit/Deploy/SecretsTest.php` |  |
| R28.6 | `input-run/tests/Feature/Deploy/ServerlessConfigTest.php`<br>`packages/warden-kobo/tests/Unit/Deploy/ServerlessLintTest.php`<br>`waybill-safe/tests/Feature/Deploy/ServerlessConfigTest.php` |  |
| R28.7 | `e2e/live/staff.live.ts`<br>`packages/warden-kobo/tests/Feature/Console/StaffCommandTest.php`<br>`packages/warden-kobo/tests/Unit/Deploy/SecretsTest.php` |  |
| R29.1 | `input-run/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/MemberAiTest.php`<br>`waybill-safe/tests/Feature/MemberAiTest.php` |  |
| R29.2 | `input-run/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/MemberAiTest.php`<br>`waybill-safe/tests/Feature/MemberAiTest.php` |  |
| R29.3 | `input-run/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/MemberAiTest.php`<br>`waybill-safe/tests/Feature/MemberAiTest.php` |  |
| R29.4 | `input-run/tests/Feature/MemberAiTest.php`<br>`packages/warden-kobo/tests/Feature/MemberAiTest.php`<br>`waybill-safe/tests/Feature/MemberAiTest.php` |  |
| R29.5 | `input-run/tests/Feature/MemberAiTest.php`<br>`waybill-safe/tests/Feature/MemberAiTest.php` |  |
| R29.6 | MANUAL: tasks.md (R29 re-included 17 Nov 2026, design 20.12); it changes no other requirement, so no behaviour to test |  |

## Gaps

None: every criterion R1.1 to R29.x has a test or a recorded manual or owner check.

## Owner-only rows (pending, not gaps)

- R18.2 and R20.23 (demo video with a real MCP session): task 15.5.
- R16.12/R19.10 style owner sign-offs: `docs/ui/shots/REVIEW.md` gates (10A.7, 11A.7, 12A.4).
- Hand-run walkthrough: 14.3 (`docs/walkthrough-14.3.md`).
