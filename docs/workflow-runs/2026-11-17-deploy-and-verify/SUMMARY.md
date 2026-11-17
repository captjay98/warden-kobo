# Run summary: 2026-11-17-deploy-and-verify

Run id: 2026-11-17-deploy-and-verify

- Gates (01-gates.md): GATES PASS. Hook suite 91 passed; package 884 passed (1 todo); waybill-safe 229 passed, 1 skipped; input-run 260 passed, 1 skipped. No failures. The package exit code was not captured because the output was piped.
- Render (02-render.md): RENDER CLEAN. `bin/deploy --app all --render` exited 0. Both apps rendered the same resource set and the template lint was clean for both. The input-run build printed a composer lock-file warning that did not affect the exit code.
- Reviewer (03-reviewer.md): verdict PASS. The reviewer could not reproduce the hook's reported failing step. All checks it re-ran passed. The reviewer suspects interference on the shared test databases but did not confirm it, and has not re-run the hook with nothing else using the database.
- Auditor (04-auditor.md): the audit stands. Tasks 10.6b to 10.6g, 10.6 and 10B.7 may stay ticked. Task 11.7 must be unticked until the repo records the Bedrock budget alert, the email used, the `aws budgets describe-budgets` output, a run of the mill-account order, and the check with the Bedrock permission removed. The auditor also could not tell which step the hook meant.

## Human-approved deploy (NOT RUN)

No deploy was run by this workflow. Nothing was sent to AWS. After reading these files, a person would run this command (shown as text only):

```
bin/deploy --app all --db-host <aurora-endpoint> --with osls
```

Approving and running that command is a human decision. This workflow does not make it.
