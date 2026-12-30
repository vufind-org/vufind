#!/bin/sh
#
# Startup script for the VuFind Jetty Server under *nix systems
#
# Configuration variables
#
# VUFIND_HOME
#   Home of the VuFind installation.
#
# SOLR_BIN
#   Home of the Solr executable scripts.
#
# SOLR_HEAP
#   Size of the Solr heap (i.e. 512M, 2G, etc.). Defaults to 1G.
#
# SOLR_HOME
#   Home of the Solr indexes and configurations.
#
# SOLR_PORT
#   Network port for Solr. Defaults to 8983.
#
# SOLR_SECURITY_MANAGER_ENABLED
#   Whether or not to enable the Java security manager (incompatible with
#   AlphaBrowse handler). Defaults to false.
#
# JAVA_HOME
#   Home of Java installation (not directly used by this script, but passed along to
#   the standard Solr control script).
#
# SOLR_ADDITIONAL_START_OPTIONS
#   Additional options to pass to the solr binary at startup.
#
# SOLR_ADDITIONAL_JVM_OPTIONS
#   Additional options to pass to the JVM when launching Solr.
#

usage()
{
    echo "Usage: $0 {start|stop|restart|status}"
    exit 1
}


[ $# -gt 0 ] || usage

# Set VUFIND_HOME
if [ -z "$VUFIND_HOME" ]
then
  # set VUFIND_HOME to the absolute path of the directory containing this script
  # https://stackoverflow.com/questions/4774054/reliable-way-for-a-bash-script-to-get-the-full-path-to-itself
  VUFIND_HOME="$(cd "$(dirname "$0")" && pwd -P)"
  if [ -z "$VUFIND_HOME" ]
  then
    exit 1
  fi
fi


if [ -z "$SOLR_HOME" ]
then
  SOLR_HOME="$VUFIND_HOME/solr/vufind"
fi

if [ -z "$SOLR_LOGS_DIR" ]
then
  SOLR_LOGS_DIR="$SOLR_HOME/logs"
fi

if [ -z "$SOLR_BIN" ]
then
  SOLR_BIN="$VUFIND_HOME/solr/vendor/bin"
fi

if [ -z "$SOLR_HEAP" ]
then
  SOLR_HEAP="1G"
fi

if [ -z "$SOLR_PORT" ]
then
  SOLR_PORT="8983"
fi

if [ -z "$SOLR_SECURITY_MANAGER_ENABLED" ]
then
  export SOLR_SECURITY_MANAGER_ENABLED="false"
fi

if [ -z "$SOLR_ADDITIONAL_START_OPTIONS" ]
then
  SOLR_ADDITIONAL_START_OPTIONS=""
fi

if [ -z "$SOLR_ADDITIONAL_JVM_OPTIONS" ]
then
  SOLR_ADDITIONAL_JVM_OPTIONS=""
fi

export SOLR_LOGS_DIR=$SOLR_LOGS_DIR

# Print the absolute path of an existing directory (fails if it does not exist).
abs_dir()
{
  (CDPATH= cd -- "$1" 2>/dev/null && pwd)
}

# Link the given jar files into the biblio lib/ directory.
link_jars()
{
  for jar in "$@"
  do
    # The shell passes an unmatched glob pattern through literally; skip it.
    [ -e "$jar" ] || continue
    if ! ln -sf "$jar" "$BIBLIO_LIB/"
    then
      echo "ERROR: Cannot create a link to $jar in $BIBLIO_LIB." >&2
      exit 1
    fi
  done
}

# The biblio core needs several jars on its classpath. Solr 10 no longer
# supports <lib/> entries in solrconfig.xml, and the core lib/ directory only
# picks up jar files directly inside it (not subdirectories). We therefore
# (re)generate symlinks in lib/ before Solr is started, from:
#   - the stable jars checked into the VuFind repo, and
#   - the "analysis-extras" module (e.g. ICU4J for the browse normalizers) of
#     the Solr installation which is started.
# Links created by an earlier run are replaced, so the directory (git-ignored)
# self-heals across Solr upgrades. Regular files and links to other places are
# kept, so a site can add its own jars.
prepare_biblio_lib()
{
  # Nothing to do for a Solr home without a biblio core.
  [ -d "$SOLR_HOME/biblio" ] || return 0

  # The link targets must be absolute paths; a relative target would be
  # resolved relative to lib/ instead of the current directory.
  if ! VUFIND_DIR=$(abs_dir "$VUFIND_HOME")
  then
    echo "ERROR: VUFIND_HOME ($VUFIND_HOME) is not a directory." >&2
    exit 1
  fi
  SOLR_HOME_DIR=$(abs_dir "$SOLR_HOME")
  BIBLIO_LIB="$SOLR_HOME_DIR/biblio/lib"

  # Use the modules of the Solr installation which is started (SOLR_BIN may
  # point outside of VuFind); fall back to the one bundled with VuFind.
  ANALYSIS_EXTRAS_LIB=""
  for dir in "$SOLR_BIN/.." "$VUFIND_DIR/solr/vendor"
  do
    if ANALYSIS_EXTRAS_LIB=$(abs_dir "$dir/modules/analysis-extras/lib")
    then
      break
    fi
  done

  mkdir -p "$BIBLIO_LIB" 2>/dev/null
  if [ ! -d "$BIBLIO_LIB" ] || [ ! -w "$BIBLIO_LIB" ]
  then
    echo "ERROR: Cannot write to $BIBLIO_LIB." >&2
    echo "Run this script as the user who owns the Solr home, or fix the owner of that directory." >&2
    exit 1
  fi

  # Remove dangling links and the links which point to our own sources.
  for link in "$BIBLIO_LIB"/*
  do
    [ -L "$link" ] || continue
    case "$(readlink "$link")" in
      "$VUFIND_DIR"/*|"$SOLR_HOME_DIR"/*|*/modules/analysis-extras/lib/*)
        rm -f "$link"
        ;;
      *)
        [ -e "$link" ] || rm -f "$link"
        ;;
    esac
  done

  link_jars "$SOLR_HOME_DIR/jars"/*.jar \
            "$VUFIND_DIR/import"/solrmarc_core_*.jar \
            "$VUFIND_DIR/import/lib"/marc4j-*.jar

  if [ -n "$ANALYSIS_EXTRAS_LIB" ]
  then
    link_jars "$ANALYSIS_EXTRAS_LIB"/*.jar
  fi
  if [ -z "$ANALYSIS_EXTRAS_LIB" ] || ! ls "$ANALYSIS_EXTRAS_LIB"/*.jar > /dev/null 2>&1
  then
    echo "WARNING: No analysis-extras jars found for Solr in $SOLR_BIN." >&2
    echo "The biblio core needs them (ICU) and will probably fail to load." >&2
  fi
}

# Only the commands which start Solr need the links; other commands such as
# "stop" or "status" may be run by a user who cannot write to the Solr home.
case "$1" in
  start|restart)
    prepare_biblio_lib
    ;;
esac

# Note: Solr 10 ignores the former option -Ddisable.configEdit=true.
"$SOLR_BIN/solr" "$1" ${SOLR_ADDITIONAL_START_OPTIONS} --port "$SOLR_PORT" --solr-home "$SOLR_HOME" -m "$SOLR_HEAP" --user-managed --jvm-opts "-Dsolr.api.config.edit.enabled=false -Dsolr.log=$SOLR_LOGS_DIR $SOLR_ADDITIONAL_JVM_OPTIONS"
