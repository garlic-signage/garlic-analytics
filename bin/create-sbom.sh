#!/bin/bash
# garlic-analytics.cdx.json: the SBOM (CycloneDX) of the composer packages without the development tools.
# Made by .github/workflows/release.yml for each release and attached to it.
set -e
cd "$(dirname "$0")/.."

composer CycloneDX:make-sbom --omit=dev --output-format=JSON --output-file=garlic-analytics.cdx.json
