#!/usr/bin/env python3
"""
Met en place le dépôt GitHub du projet Ludo: Realm of Shadows.

Prérequis : GitHub CLI (`gh`) connecté au compte propriétaire du dépôt
    gh auth login
    gh auth refresh -s project          # pour créer le tableau GitHub Projects

Utilisation (depuis la racine du dépôt) :
    python3 scripts/setup-github.py                 # tout faire
    python3 scripts/setup-github.py --dry-run       # afficher sans rien modifier
    python3 scripts/setup-github.py --assign-only   # (re)assigner les issues après
                                                    # acceptation des invitations
    python3 scripts/setup-github.py --docs-only     # régénérer docs/TACHES.md
    python3 scripts/setup-github.py --sync-sprints  # réaligner les issues existantes
                                                    # (jalon, label de sprint, période)
                                                    # après une modification de tasks.json

Le script est rejouable : il ne recrée pas ce qui existe déjà (labels, jalons,
issues de même titre).
"""
import re
import argparse
import json
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
TASKS_FILE = ROOT / "scripts" / "tasks.json"

DEFAULT_REPO = "bechirchaben/ludo-realm-of-shadows"
COLLABORATORS = ["OTCHO00", "Florian-lu"]
PROJECT_TITLE = "Ludo: Realm of Shadows — tableau"

MILESTONES = {
    0: ("Sprint 0 — cadrage et conception", "2026-12-13T12:00:00Z",
        "7 → 13 déc. : règles, Docker, modèle de données, OpenAPI, ADR, user stories, maquettes basse fidélité."),
    1: ("Sprint 1 — frameworks v0.1.0", "2026-12-20T12:00:00Z",
        "14 → 20 déc. : les 3 frameworks en v0.1.0, maquettes haute fidélité, cahier de tests."),
    2: ("Sprint 2 — tranche verticale jouable", "2026-12-27T12:00:00Z",
        "21 → 27 déc. : inscription, salon, partie synchronisée à 3, webhooks, demo-app, données de démo."),
    3: ("Sprint 3 — jeu complet (fin du jeu)", "2027-01-04T12:00:00Z",
        "28 déc. → 4 janv. : capacités, cartes, minuteur, nuit, chat, rejeu, IA, no code, RGAA, tests. "
        "Le jeu est terminé le 4 janvier."),
    4: ("Sprint 4 — livraison", "2027-01-19T12:00:00Z",
        "5 → 19 janv. : frameworks v1.0.0, dossier, rapport qualité, vidéo, soutenance."),
}
PERIOD_LABEL = re.compile(r"^(semaine \d+|sprint \d+|récurrent)$")

LABELS = {
    # zones
    "zone: php": ("4F5D95", "framework-php"),
    "zone: js": ("F1E05A", "framework-js"),
    "zone: sass": ("C6538C", "framework-sass"),
    "zone: api": ("1D76DB", "game/api — règles et contrôleurs"),
    "zone: front": ("0E8A16", "game/front — écrans du jeu"),
    "zone: db": ("336791", "Base de données, migrations, seed"),
    "zone: design": ("D4C5F9", "Maquettes, identité"),
    "zone: docs": ("0075CA", "Documentation, ADR, dossier"),
    "zone: nocode": ("FF6D5A", "n8n, Airtable"),
    "zone: ia": ("7057FF", "Modération IA, joueur virtuel"),
    "zone: qualite": ("FBCA04", "Tests, recette, accessibilité"),
    "zone: devops": ("5319E7", "Docker, CI, dépôt"),
    "zone: demo": ("BFDADC", "Mini-application de généricité"),
    "zone: gestion": ("EDEDED", "Agilité, journaux, revues"),
    # types
    "type: feature": ("A2EEEF", "Nouvelle fonctionnalité"),
    "type: bug": ("D73A4A", "Anomalie"),
    "type: docs": ("0075CA", "Documentation"),
    "type: test": ("FEF2C0", "Tests"),
    "type: chore": ("C5DEF5", "Configuration, tags, organisation"),
    # priorités MoSCoW
    "priorité: must": ("B60205", "Indispensable pour le rendu"),
    "priorité: should": ("D93F0B", "Important, bonus noté"),
    "priorité: could": ("FBCA04", "Seulement si le temps le permet"),
    # sprints
    **{f"sprint {k}": ("E4E669" if k % 2 else "C2E0C6", MILESTONES[k][0]) for k in MILESTONES},
    "récurrent": ("EDEDED", "Tâche continue sur tout le projet"),
}


class GhError(RuntimeError):
    pass


def gh(args, input_data=None, dry=False, check=True):
    cmd = ["gh", *args]
    if dry:
        print("   [dry-run] " + " ".join(cmd[:6]) + (" …" if len(cmd) > 6 else ""))
        return ""
    res = subprocess.run(cmd, input=input_data, capture_output=True, text=True, encoding="utf-8")
    if check and res.returncode != 0:
        raise GhError(res.stderr.strip() or res.stdout.strip())
    return res.stdout


def gh_api(method, path, payload=None, dry=False, check=True):
    args = ["api", "-X", method, path, "-H", "Accept: application/vnd.github+json"]
    data = None
    if payload is not None:
        args += ["--input", "-"]
        data = json.dumps(payload)
    out = gh(args, input_data=data, dry=dry, check=check)
    return json.loads(out) if out.strip() else None


def load_tasks():
    return json.loads(TASKS_FILE.read_text(encoding="utf-8"))


def issue_body(t, weeks):
    lines = [t["desc"], "", "### Critères d'acceptation"]
    lines += [f"- [ ] {c}" for c in t["crit"]]
    lines.append("")
    if when_line(t, weeks):
        lines.append(when_line(t, weeks))
    if t["branch"] != "—":
        prefix, slug = t["branch"].split("/", 1)
        lines.append(f"**Branche :** `{prefix}/<numéro-de-cette-issue>-{slug}`")
    lines.append("")
    lines.append("_Workflow : voir [CONTRIBUTING.md](../blob/main/CONTRIBUTING.md)._")
    return "\n".join(lines)


def when_line(t, weeks):
    wk = weeks.get(str(t["week"]))
    return f"**Quand :** {wk['title']} ({wk['dates']})" if wk else None


def issue_labels(t):
    labels = [f"zone: {t['area']}", f"type: {t['type']}", f"priorité: {t['prio']}"]
    labels.append(f"sprint {t['sprint']}" if t["sprint"] is not None else "récurrent")
    return labels


# ---------------------------------------------------------------- étapes

def step_repo(repo, dry):
    print("\n1. Dépôt")
    try:
        gh(["repo", "view", repo, "--json", "name"])
        print(f"   ✓ {repo} existe déjà")
    except GhError:
        if dry:
            print(f"   [dry-run] création de {repo} (public) et premier push")
            return
        print(f"   → création de {repo} (public, exigé pour le rendu)")
        gh(["repo", "create", repo, "--public", "--source", str(ROOT), "--remote", "origin", "--push",
            "--description", "Ludo: Realm of Shadows — projet semestriel S1 3A, École .decode"])
        print("   ✓ dépôt créé et code poussé")

    gh_api("PATCH", f"repos/{repo}", {
        "allow_squash_merge": True,
        "allow_merge_commit": False,
        "allow_rebase_merge": False,
        "delete_branch_on_merge": True,
        "squash_merge_commit_title": "PR_TITLE",
        "squash_merge_commit_message": "PR_BODY",
        "has_issues": True,
        "has_projects": True,
    }, dry=dry)
    print("   ✓ fusion en « Squash and merge » uniquement, branches supprimées après fusion")


def step_collaborators(repo, dry):
    print("\n2. Collaborateurs")
    for user in COLLABORATORS:
        try:
            gh_api("PUT", f"repos/{repo}/collaborators/{user}", {"permission": "push"}, dry=dry)
            print(f"   ✓ invitation envoyée à @{user} (à accepter sur https://github.com/{repo}/invitations)")
        except GhError as e:
            print(f"   ✗ @{user} : {e}")


def step_labels(repo, dry):
    print("\n3. Labels")
    for name, (color, desc) in LABELS.items():
        gh(["label", "create", name, "--repo", repo, "--color", color, "--description", desc, "--force"], dry=dry)
    obsolete = [f"semaine {i}" for i in range(1, 7)]  # anciens labels, remplacés par « sprint N »
    for default in ["bug", "documentation", "duplicate", "enhancement", "good first issue",
                    "help wanted", "invalid", "question", "wontfix", *obsolete]:
        gh(["label", "delete", default, "--repo", repo, "--yes"], dry=dry, check=False)
    print(f"   ✓ {len(LABELS)} labels (zones, types, priorités MoSCoW, sprints)")


def list_milestones(repo):
    try:
        return gh_api("GET", f"repos/{repo}/milestones?state=all&per_page=100") or []
    except GhError:
        return []  # dépôt pas encore créé (simulation)


def step_milestones(repo, dry):
    print("\n4. Jalons (sprints)")
    existing = {m["title"]: m["number"] for m in list_milestones(repo)}
    numbers = {}
    for sprint, (title, due, desc) in MILESTONES.items():
        if title in existing:
            numbers[sprint] = existing[title]
            print(f"   ✓ {title} (existe)")
            continue
        m = gh_api("POST", f"repos/{repo}/milestones",
                   {"title": title, "due_on": due, "description": desc}, dry=dry)
        numbers[sprint] = m["number"] if m else f"<nouveau sprint {sprint}>"
        print(f"   ✓ {title}")
    return numbers


def existing_issues(repo):
    out = gh(["api", "--paginate", f"repos/{repo}/issues?state=all&per_page=100",
              "--jq", ".[] | select(.pull_request == null) | [.number, .title, .html_url] | @tsv"])
    res = {}
    for line in out.splitlines():
        num, title, url = line.split("\t")
        res[title] = (int(num), url)
    return res


def step_issues(repo, milestones, data, dry):
    print("\n5. Issues")
    weeks = data["weeks"]
    known = {} if dry else existing_issues(repo)
    created, unassigned = [], []
    for t in data["tasks"]:
        if t["title"] in known:
            continue
        payload = {"title": t["title"], "body": issue_body(t, weeks), "labels": issue_labels(t)}
        if t["sprint"] is not None:
            payload["milestone"] = milestones[t["sprint"]]
        if t["assignees"]:
            payload["assignees"] = t["assignees"]
        try:
            res = gh_api("POST", f"repos/{repo}/issues", payload, dry=dry)
        except GhError:
            # Invitation pas encore acceptée : on crée sans assignation
            payload.pop("assignees", None)
            res = gh_api("POST", f"repos/{repo}/issues", payload, dry=dry)
            unassigned.append(t["title"])
        if res:
            known[t["title"]] = (res["number"], res["html_url"])
        created.append(t["title"])
        print(f"   + {t['title']}")
    print(f"   ✓ {len(created)} issues créées ({len(data['tasks']) - len(created)} existaient déjà)")
    if unassigned:
        print(f"   ⚠ {len(unassigned)} issues non assignées (invitation pas encore acceptée).")
        print("     Relancez plus tard : python3 scripts/setup-github.py --assign-only")
    return known


def step_assign(repo, data, dry):
    print("\nAssignation des issues")
    known = existing_issues(repo)
    ok = ko = 0
    for t in data["tasks"]:
        if t["title"] not in known or not t["assignees"]:
            continue
        num = known[t["title"]][0]
        try:
            res = gh_api("POST", f"repos/{repo}/issues/{num}/assignees", {"assignees": t["assignees"]}, dry=dry)
            got = {a["login"].lower() for a in (res or {}).get("assignees", [])}
            if dry or all(a.lower() in got for a in t["assignees"]):
                ok += 1
            else:
                ko += 1
        except GhError:
            ko += 1
    print(f"   ✓ {ok} issues assignées" + (f", ⚠ {ko} encore incomplètes (invitations en attente ?)" if ko else ""))


def step_sync(repo, milestones, data, dry):
    """Réaligne les issues existantes sur tasks.json : jalon, label de sprint et ligne « Quand ».
    Les cases cochées et le reste de la description ne sont pas touchés."""
    print("\n5. Synchronisation des issues existantes")
    weeks = data["weeks"]
    out = gh(["api", "--paginate", f"repos/{repo}/issues?state=all&per_page=100", "--jq",
              ".[] | select(.pull_request == null) | "
              "{number, title, body, labels: [.labels[].name], milestone: .milestone.number}"])
    current = {i["title"]: i for i in map(json.loads, out.splitlines())}
    changed = 0
    for t in data["tasks"]:
        issue = current.get(t["title"])
        if issue is None:
            continue
        payload = {}
        want_ms = milestones[t["sprint"]] if t["sprint"] is not None else None
        if want_ms != issue["milestone"]:
            payload["milestone"] = want_ms
        labels = {n for n in issue["labels"] if not PERIOD_LABEL.match(n)} | set(issue_labels(t))
        if labels != set(issue["labels"]):
            payload["labels"] = sorted(labels)
        body = issue["body"] or ""
        line = when_line(t, weeks)
        if line:
            new_body = re.sub(r"^\*\*Quand :\*\*.*$", lambda _: line, body, count=1, flags=re.M)
            if new_body != body:
                payload["body"] = new_body
        if payload:
            gh_api("PATCH", f"repos/{repo}/issues/{issue['number']}", payload, dry=dry)
            changed += 1
            print(f"   ~ #{issue['number']} {t['title']}  ({', '.join(payload)})")
    print(f"   ✓ {changed} issues mises à jour")

    planned = {title for title, _, _ in MILESTONES.values()}
    for m in list_milestones(repo):
        if m["title"] not in planned and m["open_issues"] + m["closed_issues"] == 0:
            gh_api("DELETE", f"repos/{repo}/milestones/{m['number']}", dry=dry)
            print(f"   − ancien jalon vide supprimé : {m['title']}")


def step_protection(repo, dry):
    print("\n6. Protection de la branche main")
    payload = {
        "required_status_checks": {
            "strict": True,  # la branche doit être à jour avec main avant fusion
            "contexts": [
                "Titre de PR (Conventional Commits)",
                "PHP (syntaxe + PHPStan)",
                "JavaScript (syntaxe)",
                "SASS (compilation)",
                "Pas de secret commité",
            ],
        },
        "enforce_admins": True,
        "required_pull_request_reviews": {
            "required_approving_review_count": 1,
            "dismiss_stale_reviews": True,
            "require_code_owner_reviews": False,
        },
        "restrictions": None,
        "required_linear_history": True,
        "allow_force_pushes": False,
        "allow_deletions": False,
        "required_conversation_resolution": True,
    }
    try:
        gh_api("PUT", f"repos/{repo}/branches/main/protection", payload, dry=dry)
        print("   ✓ main : PR obligatoire, 1 relecture, CI verte, branche à jour, historique linéaire")
    except GhError as e:
        print(f"   ✗ {e}\n     (la protection exige un dépôt public ou un compte GitHub Pro)")


def step_project(repo, issues, dry):
    print("\n7. Tableau GitHub Projects")
    owner = repo.split("/")[0]
    try:
        if dry:
            print(f"   [dry-run] création du projet « {PROJECT_TITLE} » et ajout de {len(issues)} issues")
            return
        projects = json.loads(gh(["project", "list", "--owner", owner, "--format", "json", "--limit", "100"]))
        number = next((p["number"] for p in projects.get("projects", []) if p["title"] == PROJECT_TITLE), None)
        if number is None:
            number = json.loads(gh(["project", "create", "--owner", owner, "--title", PROJECT_TITLE,
                                    "--format", "json"]))["number"]
            print(f"   ✓ projet n°{number} créé")
        gh(["project", "link", str(number), "--owner", owner, "--repo", repo], check=False)
        for _, url in issues.values():
            gh(["project", "item-add", str(number), "--owner", owner, "--url", url], check=False)
        print(f"   ✓ {len(issues)} issues ajoutées au tableau")
        print(f"   → Ouvrez https://github.com/users/{owner}/projects/{number}, passez la vue en « Board »")
        print("     et groupez par « Milestone » ou filtrez par assigné.")
    except GhError as e:
        print(f"   ✗ {e}\n     Lancez « gh auth refresh -s project » puis relancez le script.")


def write_taches_md(data):
    weeks = data["weeks"]
    people = ["bechirchaben", "OTCHO00", "Florian-lu"]
    md = ["# Répartition des tâches", "",
          "> Généré depuis `scripts/tasks.json` (`python3 scripts/setup-github.py --docs-only`).",
          "> La source de vérité pendant le projet, ce sont **les issues GitHub** et le tableau GitHub Projects.", "",
          "## Zones de responsabilité", "",
          "| Membre | Zone principale | Tâches croisées (pour savoir tout expliquer) |",
          "|---|---|---|",
          "| @bechirchaben (Bach) | framework-php, game/api, base de données, Docker, webhooks | relecture de framework-js, assemblage du dossier |",
          "| @OTCHO00 | framework-js, écrans du jeu, OpenAPI, IA, demo-app | état filtré de l'API, Tour Nocturne, chat côté API |",
          "| @Florian-lu | framework-sass, maquettes, plateau SVG, no code, accessibilité | données de démo (PHP/SQL), écran de rejeu (JS) |",
          "", "## Charge par personne", "",
          "| Membre | Tâches individuelles | Tâches partagées |", "|---|---|---|"]
    for p in people:
        solo = sum(1 for t in data["tasks"] if t["assignees"] == [p])
        shared = sum(1 for t in data["tasks"] if p in t["assignees"] and len(t["assignees"]) > 1)
        md.append(f"| @{p} | {solo} | {shared} |")
    md += ["", "## Les sprints de chacun", "",
           "> Objectifs et démonstrations de fin de sprint : voir [SPRINTS.md](SPRINTS.md)."]
    for p in people:
        md += ["", f"### @{p}", "", "| Sprint | Tâches |", "|---|---|"]
        for k, (title, _, _) in MILESTONES.items():
            mine = [t["title"] + (" _(partagée)_" if len(t["assignees"]) > 1 else "")
                    + (f" _({t['prio']})_" if t["prio"] != "must" else "")
                    for t in data["tasks"] if t["sprint"] == k and p in t["assignees"]]
            md.append(f"| {title} | {'<br>'.join(mine) or '—'} |")
    for w in ["1", "2", "3", "4", "5", "6", "0"]:
        tasks = [t for t in data["tasks"] if str(t["week"]) == w]
        if not tasks:
            continue
        if w == "0":
            md += ["", "## Tout au long du projet", ""]
        else:
            md += ["", f"## {weeks[w]['title']} ({weeks[w]['dates']})", ""]
        md += ["| Tâche | Qui | Priorité | Branche |", "|---|---|---|---|"]
        for t in tasks:
            who = ", ".join(f"@{a}" for a in t["assignees"]) or "_libre_"
            br = f"`{t['branch']}`" if t["branch"] != "—" else "—"
            md.append(f"| {t['title']} | {who} | {t['prio']} | {br} |")
    (ROOT / "docs" / "TACHES.md").write_text("\n".join(md) + "\n", encoding="utf-8")
    print("✓ docs/TACHES.md régénéré")


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--repo", default=DEFAULT_REPO, help=f"propriétaire/nom (défaut : {DEFAULT_REPO})")
    ap.add_argument("--dry-run", action="store_true", help="n'effectue aucune modification")
    ap.add_argument("--assign-only", action="store_true", help="assigne seulement les issues existantes")
    ap.add_argument("--docs-only", action="store_true", help="régénère seulement docs/TACHES.md")
    ap.add_argument("--skip-project", action="store_true", help="ne crée pas le tableau GitHub Projects")
    ap.add_argument("--sync-sprints", action="store_true",
                    help="réaligne labels, jalons et issues existantes sur tasks.json")
    a = ap.parse_args()

    data = load_tasks()
    if a.docs_only:
        write_taches_md(data)
        return

    try:
        gh(["auth", "status"])
    except (GhError, FileNotFoundError):
        sys.exit("✗ GitHub CLI absent ou non connecté. Installez-le (https://cli.github.com) puis : gh auth login")

    if a.assign_only:
        step_assign(a.repo, data, a.dry_run)
        return

    if a.sync_sprints:
        print(f"Synchronisation des sprints de {a.repo}" + (" (simulation)" if a.dry_run else ""))
        step_labels(a.repo, a.dry_run)
        milestones = step_milestones(a.repo, a.dry_run)
        step_sync(a.repo, milestones, data, a.dry_run)
        return

    print(f"Mise en place de {a.repo}" + (" (simulation)" if a.dry_run else ""))
    step_repo(a.repo, a.dry_run)
    step_collaborators(a.repo, a.dry_run)
    step_labels(a.repo, a.dry_run)
    milestones = step_milestones(a.repo, a.dry_run)
    issues = step_issues(a.repo, milestones, data, a.dry_run)
    step_protection(a.repo, a.dry_run)
    if not a.skip_project:
        step_project(a.repo, issues, a.dry_run)
    print("\nTerminé. Prochaine étape : @OTCHO00 et @Florian-lu acceptent l'invitation,")
    print("puis : python3 scripts/setup-github.py --assign-only")


if __name__ == "__main__":
    main()
