#!/usr/bin/env python3
"""Provision a Timeweb Cloud VPS for the recruitment-training-platform and
bootstrap it with Docker + this repository, ready to `docker compose up -d`.

Uses the public Timeweb Cloud REST API (https://timeweb.cloud/api-docs,
base URL https://api.timeweb.cloud/api/v1). Requires a personal API token
from the Timeweb Cloud control panel (Settings -> API), passed via the
TIMEWEB_TOKEN environment variable — never hardcode it here or commit it.

Endpoint paths below were verified against a live account (2026-08-17):
GET /os/servers, GET /presets/servers, GET /ssh-keys, GET /servers,
POST /servers. Field names for POST /servers (name, os_id, preset_id,
ssh_keys_ids, is_ddos_guard, bandwidth) match the official timeweb-cloud
Python SDK (github.com/timeweb-cloud/sdk-python) v0.12.2. `cloud_init` is
additionally documented as a supported field by the official Terraform
provider (terraform-provider-timeweb-cloud) but was not exercised live in
this environment — verify the bootstrap actually ran (see NEXT_STEPS.txt
on the server) and fall back to pasting the cloud-init script into the
control panel's UI if it's silently ignored by your account's API version.

Usage:
    # Discover available OS / hardware preset / your uploaded SSH key IDs
    python3 provision.py list-options

    # Create the server and bootstrap it via cloud-init
    python3 provision.py create \
        --os-id 99 \
        --preset-id 2453 \
        --ssh-key-id <your-ssh-key-id> \
        --repo-url https://github.com/mihazav7/mihail.git \
        --branch claude/recruitment-training-platform-nbqdm6

    # No SSH key uploaded yet? Omit --ssh-key-id: Timeweb generates a root
    # password and shows/emails it instead.

This does NOT put secrets (DB password, hh.ru client secret, etc.) on the
server automatically. Cloud-init only installs Docker/Compose and clones the
repo with a template .env. SSH into the server afterwards, fill in the real
.env values, and run `docker compose up -d`.
"""

import argparse
import json
import os
import sys
import urllib.request
import urllib.error

API_BASE = "https://api.timeweb.cloud/api/v1"

# 100..1000 Mbps in steps of 100, per the official SDK's validation rule.
VALID_BANDWIDTH = set(range(100, 1100, 100))


def api_request(token: str, method: str, path: str, body: dict | None = None) -> dict:
    url = f"{API_BASE}{path}"
    data = json.dumps(body).encode("utf-8") if body is not None else None
    req = urllib.request.Request(url, data=data, method=method)
    req.add_header("Authorization", f"Bearer {token}")
    req.add_header("Content-Type", "application/json")
    try:
        with urllib.request.urlopen(req) as resp:
            return json.loads(resp.read().decode("utf-8") or "{}")
    except urllib.error.HTTPError as e:
        detail = e.read().decode("utf-8", errors="replace")
        print(f"Timeweb Cloud API error {e.code} on {method} {path}: {detail}", file=sys.stderr)
        raise


def require_token() -> str:
    token = os.environ.get("TIMEWEB_TOKEN")
    if not token:
        print("Set TIMEWEB_TOKEN in the environment first (see .env.example).", file=sys.stderr)
        sys.exit(1)
    return token


def cmd_list_options(args: argparse.Namespace) -> None:
    token = require_token()
    print("== Operating systems (os_id) ==")
    print(json.dumps(api_request(token, "GET", "/os/servers"), ensure_ascii=False, indent=2))
    print("\n== Hardware presets (preset_id) ==")
    print(json.dumps(api_request(token, "GET", "/presets/servers"), ensure_ascii=False, indent=2))
    print("\n== Your SSH keys (ssh_keys_ids) ==")
    print(json.dumps(api_request(token, "GET", "/ssh-keys"), ensure_ascii=False, indent=2))


def build_cloud_init(repo_url: str, branch: str) -> str:
    return f"""#cloud-config
package_update: true
packages:
  - docker.io
  - docker-compose-plugin
  - git
runcmd:
  - systemctl enable --now docker
  - git clone --branch {branch} --single-branch {repo_url} /opt/recruitment-training-platform
  - cp /opt/recruitment-training-platform/.env.example /opt/recruitment-training-platform/.env
  - echo "Bootstrap done. SSH in, edit /opt/recruitment-training-platform/.env with real secrets, then: cd /opt/recruitment-training-platform && docker compose up -d" > /root/NEXT_STEPS.txt
"""


def cmd_create(args: argparse.Namespace) -> None:
    token = require_token()

    if args.bandwidth not in VALID_BANDWIDTH:
        print(f"--bandwidth must be one of {sorted(VALID_BANDWIDTH)}", file=sys.stderr)
        sys.exit(1)

    body = {
        "name": args.name,
        "os_id": args.os_id,
        "preset_id": args.preset_id,
        "is_ddos_guard": args.ddos_guard,
        "bandwidth": args.bandwidth,
        "cloud_init": build_cloud_init(args.repo_url, args.branch),
    }
    if args.ssh_key_id is not None:
        body["ssh_keys_ids"] = [args.ssh_key_id]
    if args.comment:
        body["comment"] = args.comment

    result = api_request(token, "POST", "/servers", body)
    print(json.dumps(result, ensure_ascii=False, indent=2))
    if args.ssh_key_id is None:
        print(
            "\nNo SSH key was attached — Timeweb Cloud generates a root password for this "
            "server; check the control panel or your account email for it."
        )
    print(
        "Server creation requested. Once it boots, SSH in and check /root/NEXT_STEPS.txt, "
        "then fill in .env and run `docker compose up -d`."
    )


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = parser.add_subparsers(dest="command", required=True)

    sub.add_parser("list-options", help="List available os_id/preset_id/ssh_keys_ids").set_defaults(func=cmd_list_options)

    create = sub.add_parser("create", help="Create and bootstrap the server")
    create.add_argument("--name", default=os.environ.get("TIMEWEB_SERVER_NAME", "recruitment-training-platform"))
    create.add_argument("--os-id", type=int, required=True)
    create.add_argument("--preset-id", type=int, required=True)
    create.add_argument("--ssh-key-id", type=int, default=None, help="Omit to get an auto-generated root password instead")
    create.add_argument("--bandwidth", type=int, default=200, help="Mbps, one of 100..1000 step 100 (default 200)")
    create.add_argument("--ddos-guard", action="store_true", help="Enable DDoS protection (costs extra)")
    create.add_argument("--comment", default="Recruitment-to-adaptation training platform")
    create.add_argument("--repo-url", default="https://github.com/mihazav7/mihail.git")
    create.add_argument("--branch", default="claude/recruitment-training-platform-nbqdm6")
    create.set_defaults(func=cmd_create)

    args = parser.parse_args()
    args.func(args)


if __name__ == "__main__":
    main()
