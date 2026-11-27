#!/usr/bin/env python3
"""Watch the mai-gida Hermes board and return on the first thing Kiro must act on.

usage: _watch.py [--minutes 27] [--interval 45] [--settle 75]

Prints one report and exits 0. The first line is one of:
  EVENT   a card finished, blocked, failed, or the board went idle with work left
  NOCHANGE  nothing needing Kiro happened inside the time limit (run it again)
Read-only: it never changes a card, a branch or a file.
"""
import argparse
import json
import subprocess
import sys
import time

BOARD = "mai-gida"
STUCK_SECONDS = 100 * 60  # a card running this long is reported (max-runtime is 3 to 4 h)


def cards():
    out = subprocess.run(["hermes", "kanban", "--board", BOARD, "list", "--json"], capture_output=True, text=True, timeout=60)
    if out.returncode != 0:
        raise RuntimeError(out.stderr.strip() or "hermes kanban list failed")
    return {c["id"]: c for c in json.loads(out.stdout)}


def last_commit(path):
    if not path:
        return "-"
    r = subprocess.run(["git", "-C", path, "log", "-1", "--format=%h %s"], capture_output=True, text=True)
    return (r.stdout.strip() or "-")[:110]


def summary(card_id):
    r = subprocess.run(["hermes", "kanban", "--board", BOARD, "show", card_id], capture_output=True, text=True, timeout=60)
    for line in r.stdout.splitlines():
        if "completed {" in line and "'summary'" in line:
            return line.split("'summary': ", 1)[-1][:260]
    lines = [ln for ln in r.stdout.splitlines() if ln.strip()]
    return " | ".join(lines[-2:])[:260]


def diff(before, now):
    events = []
    for cid, c in now.items():
        old = before.get(cid, {}).get("status")
        st = c["status"]
        if st != old and st in ("done", "blocked", "review"):
            events.append((cid, c, f"{old} -> {st}"))
        elif st != old and old == "running" and st in ("ready", "todo"):
            events.append((cid, c, f"{old} -> {st} (released or retried)"))
    return events


def idle_with_work(now):
    st = [c["status"] for c in now.values()]
    return "running" not in st and "ready" not in st and ("todo" in st or "blocked" in st)


def stuck(now):
    t = time.time()
    return [c for c in now.values() if c["status"] == "running" and c.get("started_at") and t - c["started_at"] > STUCK_SECONDS]


def report(before, now, reasons):
    lines = ["EVENT " + "; ".join(reasons)]
    for cid, c, change in diff(before, now):
        lines.append(f"- {cid} {c['title'][:55]}: {change} | lane {c.get('workspace_path', '').split('/')[-1]} | {last_commit(c.get('workspace_path'))}")
        if c["status"] in ("done", "blocked"):
            lines.append(f"    {summary(cid)}")
    by = {}
    for c in now.values():
        by[c["status"]] = by.get(c["status"], 0) + 1
    lines.append("board: " + ", ".join(f"{k}={v}" for k, v in sorted(by.items())))
    for c in stuck(now):
        lines.append(f"- STUCK? {c['id']} {c['title'][:50]} running {int((time.time() - c['started_at']) / 60)} min")
    return "\n".join(lines)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--minutes", type=int, default=27)
    ap.add_argument("--interval", type=int, default=45)
    ap.add_argument("--settle", type=int, default=75)
    a = ap.parse_args()

    before = cards()
    deadline = time.time() + a.minutes * 60
    while time.time() < deadline:
        time.sleep(a.interval)
        try:
            now = cards()
        except Exception as e:  # a hiccup in the CLI must not end the watch
            print(f"(watch: {e})", file=sys.stderr)
            continue
        reasons = [f"{len(diff(before, now))} card change(s)"] if diff(before, now) else []
        if not reasons and idle_with_work(now):
            reasons.append("board idle with cards left")
        if not reasons and stuck(now):
            reasons.append("a card looks stuck")
        if reasons:
            time.sleep(a.settle)  # let a sibling card that is about to finish land in the same report
            now = cards()
            print(report(before, now, reasons))
            return 0
    print("NOCHANGE board=" + json.dumps({k: v["status"] for k, v in cards().items() if v["status"] != "done"}))
    return 0


if __name__ == "__main__":
    sys.exit(main())
