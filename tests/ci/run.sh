#!/usr/bin/env bash
# Compatibility checks for this plugin. The organisation's shared workflow (hginnerup-wordpress/.github,
# wordpress-compat.yml) runs it on a fresh WordPress with the plugin active:
#   run.sh bare    the plugin alone, without ACF
#   run.sh stack   with $STACK (acf-pro or scf): a Link field and a menu anchor follow a changed slug
# It uses `wp` (WP-CLI for the test site), `wpci` (page checks, see the shared workflow) and the
# variables WP_DIR, STACK, FIXTURES_DIR and WPCI_TMP. The admin is logged in (wpci login).
set -euo pipefail
pages="$WPCI_TMP"
status=0
check() { "$@" || status=1; }

case "${1:-}" in
  bare)
    # Without ACF the plugin still loads its tools page (menu anchors need no ACF).
    check wpci get '/wp-admin/tools.php?page=page-link-references-for-acf' "$pages/tools.html" --admin
    check wpci html "$pages/tools.html" 'Page links (ACF)'
    ;;

  stack)
    if [ "$STACK" = none ]; then
      echo "Stack none: the checks above (bare) are all."; exit 0
    fi
    mkdir -p "$WP_DIR/wp-content/mu-plugins"
    cp "$FIXTURES_DIR/mu-plugins/plrefs-test-fields.php" "$WP_DIR/wp-content/mu-plugins/"
    wp eval-file "$FIXTURES_DIR/links.php"

    echo "A stored reference follows the changed slug; the menu anchor renders"
    check wpci get /link-source/ "$pages/source.html"
    check wpci html "$pages/source.html" \
      'class="plrefs-test-link" href="/link-target-moved/"' \
      'href="/link-target-moved/#section-two"'
    check wpci no-html "$pages/source.html" '/link-target/"'
    check wpci get /link-target-moved/ "$pages/target.html"

    echo "The tools page lists the reference"
    check wpci get '/wp-admin/tools.php?page=page-link-references-for-acf' "$pages/tools.html" --admin
    check wpci html "$pages/tools.html" 'Page links (ACF)'
    ;;

  *)
    echo "usage: run.sh bare|stack" >&2; exit 2 ;;
esac
exit "$status"
