# Security Policy

## Supported scope

Security fixes are accepted for the current default branch.

## Reporting a vulnerability

Please do not disclose credentials, tokens, private data, or exploitable vulnerability details in a public issue. Use GitHub's private vulnerability reporting feature for this repository when available. If private reporting is unavailable, contact the repository maintainer privately through GitHub.

Include the affected component, impact, reproduction steps, and any suggested mitigation. Allow time for investigation and a fix before public disclosure.

## Deployment warning

This repository is intended for local development and demonstration. The default credentials, unauthenticated diagnostic routes, monitoring interfaces, host-level exporter mounts, and privileged cAdvisor container are not suitable for direct public exposure. Review the security boundaries in [the architecture guide](docs/architecture.md) before deploying it anywhere beyond a trusted local machine.
