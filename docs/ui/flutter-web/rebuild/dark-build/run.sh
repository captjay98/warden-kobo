#!/bin/sh
D=/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/dark-build
ORIGIN=http://127.0.0.1:8214 OUT=$D/base-light/ SCHEME=light node $D/capture.mjs > $D/base-light.log 2>&1
ORIGIN=http://127.0.0.1:8213 OUT=$D/new-light/ SCHEME=light node $D/capture.mjs > $D/new-light.log 2>&1
ORIGIN=http://127.0.0.1:8213 OUT=$D/new-dark/ SCHEME=dark node $D/capture.mjs > $D/new-dark.log 2>&1
echo finished > $D/run.done
