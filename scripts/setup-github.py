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

Le script est rejouable : il ne recrée pas ce qui existe déjà (labels, jalons,
issues de même titre).
"""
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
    1: ("Sprint 1 — conception et frameworks v0.1.0", "2026-12-20T22:59:00Z",
        "Semaines 1-2 (7 → 20 déc.) : règles, conception, ADR, frameworks v0.1.0, maquettes."),
    2: ("Sprint 2 — tranche verticale et richesse du jeu", "2027-01-03T22:59:00Z",
        "Semaines 3-4 (21 déc. → 3 janv.) : partie synchronisée à 3, capacités, cartes, chat, rejeu."),
    3: ("Sprint 3 — no code, IA, qualité, livraison", "2027-01-19T22:59:00Z",
        "Semaines 5-6 (4 → 19 janv.) : webhooks, n8n, IA, tests, RGAA, v1.0.0, dossier."),
}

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
    # semaines
    **{f"semaine {i}": ("E4E669" if i % 2 else "C2E0C6", f"Semaine {i} du plan") for i in range(1, 7)},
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
    wk = weeks.get(str(t["week"]))
    lines = [t["desc"], "", "### Critères d'acceptation"]
    lines += [f"- [ ] {c}" for c in t["crit"]]
    lines.append("")
    if wk:
        lines.append(f"**Quand :** {wk['title']} ({wk['dates']})")
    if t["branch"] != "—":
        prefix, slug = t["branch"].split("/", 1)
        lines.append(f"**Branche :** `{prefix}/<numéro-de-cette-issue>-{slug}`")
    lines.append("")
    lines.append("_Workflow : voir [CONTRIBUTING.md](../blob/main/CONTRIBUTING.md)._")
    return "\n".join(lines)


def issue_labels(t):
    labels = [f"zone: {t['area']}", f"type: {t['type']}", f"priorité: {t['prio']}"]
    labels.append(f"semaine {t['week']}" if t["week"] else "récurrent")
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
    for default in ["bug", "documentation", "duplicate", "enhancement", "good first issue",
                    "help wanted", "invalid", "question", "wontfix"]:
        gh(["label", "delete", default, "--repo", repo, "--yes"], dry=dry, check=False)
    print(f"   ✓ {len(LABELS)} labels (zones, types, priorités MoSCoW, semaines)")


def step_milestones(repo, dry):
    print("\n4. Jalons (sprints)")
    existing = {} if dry else {m["title"]: m["number"] for m in
                               (gh_api("GET", f"repos/{repo}/milestones?state=all&per_page=100") or [])}
    numbers = {}
    for sprint, (title, due, desc) in MILESTONES.items():
        if title in existing:
            numbers[sprint] = existing[title]
            print(f"   ✓ {title} (existe)")
            continue
        m = gh_api("POST", f"repos/{repo}/milestones",
                   {"title": title, "due_on": due, "description": desc}, dry=dry)
        numbers[sprint] = m["number"] if m else sprint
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
        if t["sprint"]:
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
