# Build for Anthropic's OSS Scanner

[OSS Scanner](https://github.com/anthropics/oss-scanner) is an opt-in service
which looks for vulnerabilities in open-source projects and reports them to the
maintainers. It builds a container image of the project from a Dockerfile and
then audits the project inside it without network access.

`Dockerfile` in this directory is that Dockerfile for VuFind®. The comment at its
top describes what the image contains, the accounts in it and how to start the
services. Nothing in VuFind® itself uses this directory.

The enrollment (`projects/vufind/project.yaml` in the scanner's repository)
points to the file with `dockerfile: .oss-scanner/Dockerfile`.

## Building and trying it

The build context is the repository root. Use a fresh clone, as the scanner
does, so that local files (`vendor`, `node_modules`, a Solr index, local
configuration) do not get into the image:

```bash
git clone --depth 1 https://github.com/vufind-org/vufind.git vufind-scan
docker build -t vufind-oss-scanner -f vufind-scan/.oss-scanner/Dockerfile vufind-scan
docker run --rm -it --network none vufind-oss-scanner bash
```

Podman works the same way (`podman build`, `podman run`). In the container:

```bash
vufind-start
curl -s 'http://localhost/vufind/api/v1/search?lookfor=&limit=0'
vufind-phpunit --testsuite AllUnitTests
```

The scanner's own check (`tools/check vufind` in its repository) builds the
image and opens such a shell in the same way.

## Keeping it working

The build fails on purpose when a step no longer does what it should: when a
default setting which the Dockerfile changes has been renamed in
`config/vufind/config.ini`, when the search finds no records, or when the
accounts cannot be created or logged in. Failing unit tests do not fail the
build.
