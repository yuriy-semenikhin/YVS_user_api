#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
project="yvs-test-$$"
compose() {
  docker compose -p "$project" -f compose.test.yaml "$@"
}
trap 'compose down --volumes' EXIT
compose up --build --abort-on-container-exit --exit-code-from tests
