# Traceability (task level)

Generated on 16 Nov 2026 from `.kiro/specs/warden-kobo/tasks.md`: each requirement R1 to R20, the tasks that cite it, and how many are ticked. A task is ticked only after its tests are green (the commit subject names the run). This is the first half of task 14.4; the second half, mapping each requirement's acceptance checks to a named test or a recorded manual check, is still open and is not claimed here.

| Requirement | Tasks citing it | Ticked | Open tasks |
|---|---|---|---|
| R1 | 12 | 9 | 10A.7, 14.4, 15.4 |
| R2 | 5 | 5 | - |
| R3 | 3 | 3 | - |
| R4 | 10 | 10 | - |
| R5 | 9 | 9 | - |
| R6 | 17 | 17 | - |
| R7 | 5 | 5 | - |
| R8 | 3 | 3 | - |
| R9 | 5 | 5 | - |
| R10 | 3 | 3 | - |
| R11 | 10 | 10 | - |
| R12 | 6 | 6 | - |
| R13 | 4 | 4 | - |
| R14 | 8 | 8 | - |
| R15 | 10 | 8 | 11.7, 15.2 |
| R16 | 23 | 19 | 10.6, 12A.4, 14.3, 15.2 |
| R17 | 6 | 6 | - |
| R18 | 9 | 2 | 10.6, 10B.7, 11.7, 15.1, 15.2, 15.5, 15.7 |
| R19 | 42 | 37 | 10A.7, 11A.7, 12A.4, 14.3, 14.4 |
| R20 | 43 | 35 | 10.6, 10B.7, 11.7, 14.3, 14.4, 15.1, 15.5, 15.7 |

Tasks with no requirement citation: 1.6.

## Open and why

- Deploy and live checks (10.6, 10B.7, 11.7, 15.1, 15.2): need a host and credentials.
- Owner UI sign-off (10A.7, 11A.7, 12A.4): the owner reviews the screenshots in `docs/ui/shots/REVIEW.md` in one sitting per app.
- Hand-run walkthrough (14.3): a person drives both apps in a real browser and Kiro; Playwright asserts the same paths but is not the hand run.
- Public repository, demo video, Devpost text (15.4, 15.5, 15.7): need the owner's go-ahead, recording and the live URLs.
