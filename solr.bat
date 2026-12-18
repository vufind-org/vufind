@echo off
rem Startup script for the VuFind Jetty Server under Windows
rem
rem Configuration variables
rem
rem VUFIND_HOME
rem   Home of the VuFind installation.
rem
rem SOLR_BIN
rem   Home of the Solr executable scripts.
rem
rem SOLR_HEAP
rem   Size of the Solr heap (i.e. 512M, 2G, etc.). Defaults to 1G.
rem
rem SOLR_HOME
rem   Home of the Solr indexes and configurations.
rem
rem SOLR_PORT
rem   Network port for Solr. Defaults to 8983.
rem
rem SOLR_SECURITY_MANAGER_ENABLED
rem   Whether or not to enable the Java security manager (incompatible with
rem   AlphaBrowse handler). Defaults to false.
rem
rem JAVA_HOME
rem   Home of Java installation (not directly used by this script, but passed along to
rem   the standard Solr control script).
rem
rem SOLR_ADDITIONAL_START_OPTIONS
rem   Additional options to pass to the solr binary at startup.
rem
rem SOLR_ADDITIONAL_JVM_OPTIONS
rem   Additional options to pass to the JVM when launching Solr.

rem Make sure that environment edits are local and that we have access to the
rem Windows command extensions.
setlocal enableextensions
if not errorlevel 1 goto extensionsokay
echo Unable to enable Windows command extensions.
goto end
:extensionsokay

rem Unrecognized action -- display help text
if "!%1!"=="!!" goto usage

rem Set VUFIND_HOME (if not already set)
if not "!%VUFIND_HOME%!"=="!!" goto vufindhomefound
rem VUFIND_HOME not set -- try to call env.bat to
rem fix the problem before we give up completely
if exist env.bat goto useenvbat
rem If env.bat doesn't exist, the user hasn't run the installer yet.
echo WARNING: env.bat does not exist -- trying default environment settings.
echo Please run "php install.php" to correct this problem.
rem Extract path from current batch file and trim trailing slash:
set VUFIND_HOME=%~dp0%
set VUFIND_HOME=%VUFIND_HOME:~0,-1%
goto vufindhomefound
:useenvbat
call env > nul
if not "!%VUFIND_HOME%!"=="!!" goto vufindhomefound
echo You need to set the VUFIND_HOME environmental variable before running this script.
goto end
:vufindhomefound

rem Set SOLR_HOME
if not "!%SOLR_HOME%!"=="!!" goto solrhomeset
set SOLR_HOME=%VUFIND_HOME%\solr\vufind
:solrhomeset

rem Set SOLR_LOGS_DIR
if not "!%SOLR_LOGS_DIR%!"=="!!" goto solrlogsdirset
set SOLR_LOGS_DIR=%SOLR_HOME%\logs
:solrlogsdirset

rem Set SOLR_BIN
if not "!%SOLR_BIN%!"=="!!" goto solrbinset
set SOLR_BIN=%VUFIND_HOME%\solr\vendor\bin
:solrbinset

rem Set SOLR_HEAP
if not "!%SOLR_HEAP%!"=="!!" goto solrheapset
set SOLR_HEAP=1G
:solrheapset

rem Set SOLR_PORT
if not "!%SOLR_PORT%!"=="!!" goto solrportset
set SOLR_PORT=8983
:solrportset

rem Set SOLR_SECURITY_MANAGER_ENABLED
if not "!%SOLR_SECURITY_MANAGER_ENABLED%!"=="!!" goto solrsecmanset
set SOLR_SECURITY_MANAGER_ENABLED=false
:solrsecmanset

rem The biblio core needs several jars on its classpath. Solr 10 no longer
rem supports lib entries in solrconfig.xml, and the core lib directory only
rem picks up jar files directly inside it (not subdirectories). We therefore
rem copy the jars there before Solr is started (solr.sh uses symbolic links
rem for the same purpose, but those need special privileges on Windows), from:
rem   - the stable jars checked into the VuFind repo, and
rem   - the "analysis-extras" module (e.g. ICU4J for the browse normalizers) of
rem     the Solr installation which is started.
rem Only the commands which start Solr need the jars.
if /i "%1"=="start" goto preparebibliolib
if /i "%1"=="restart" goto preparebibliolib
goto bibliolibready
:preparebibliolib
rem Nothing to do for a Solr home without a biblio core.
if not exist "%SOLR_HOME%\biblio\" goto bibliolibready
set BIBLIO_LIB=%SOLR_HOME%\biblio\lib
rem The names of the copied jars are kept in a list. This allows removing jars
rem which are no longer needed (e.g. after a Solr upgrade) without touching
rem jars which were added by the site.
set BIBLIO_LIB_LIST=%SOLR_HOME%\biblio\lib-vufind.txt
rem Use the modules of the Solr installation which is started (SOLR_BIN may
rem point outside of VuFind); fall back to the one bundled with VuFind.
set ANALYSIS_EXTRAS_LIB=%SOLR_BIN%\..\modules\analysis-extras\lib
if not exist "%ANALYSIS_EXTRAS_LIB%\*.jar" set ANALYSIS_EXTRAS_LIB=%VUFIND_HOME%\solr\vendor\modules\analysis-extras\lib
if exist "%ANALYSIS_EXTRAS_LIB%\*.jar" goto analysisextrasfound
echo WARNING: No analysis-extras jars found for Solr in %SOLR_BIN%.
echo The biblio core needs them (ICU) and will probably fail to load.
:analysisextrasfound
if not exist "%BIBLIO_LIB%\" mkdir "%BIBLIO_LIB%"
if exist "%BIBLIO_LIB%\" goto bibliolibexists
echo ERROR: Cannot create %BIBLIO_LIB%.
goto end
:bibliolibexists
rem Copy only the jars which are missing or different: a running Solr
rem (restart) locks the jars which it uses.
type nul > "%BIBLIO_LIB_LIST%.new"
for %%f in ("%SOLR_HOME%\jars\*.jar" "%VUFIND_HOME%\import\solrmarc_core_*.jar" "%VUFIND_HOME%\import\lib\marc4j-*.jar" "%ANALYSIS_EXTRAS_LIB%\*.jar") do (
  fc /b "%%~ff" "%BIBLIO_LIB%\%%~nxf" > nul 2>&1 || copy /y "%%~ff" "%BIBLIO_LIB%" > nul || echo ERROR: Cannot copy %%~nxf to the biblio lib directory.
  >> "%BIBLIO_LIB_LIST%.new" echo %%~nxf
)
rem Remove the jars from an earlier run which are no longer needed.
if not exist "%BIBLIO_LIB_LIST%" goto bibliolibcleaned
for /f "usebackq delims=" %%f in ("%BIBLIO_LIB_LIST%") do (
  findstr /i /x /l /c:"%%f" "%BIBLIO_LIB_LIST%.new" > nul || if exist "%BIBLIO_LIB%\%%f" del /q "%BIBLIO_LIB%\%%f"
)
:bibliolibcleaned
move /y "%BIBLIO_LIB_LIST%.new" "%BIBLIO_LIB_LIST%" > nul
:bibliolibready

rem Note: Solr 10 ignores the former option -Ddisable.configEdit=true.
call %SOLR_BIN%\solr.cmd %1 %SOLR_ADDITIONAL_START_OPTIONS% --port %SOLR_PORT% --solr-home %SOLR_HOME% -m %SOLR_HEAP% --user-managed --jvm-opts "-Dsolr.api.config.edit.enabled=false -Dsolr.log=%SOLR_LOGS_DIR% %SOLR_ADDITIONAL_JVM_OPTIONS%"
goto end

:usage
echo Usage: solr {start/stop/restart/status}
goto end

:end
rem We're all done -- close down the local environment.
endlocal
