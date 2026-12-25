# Security policy

## Supported versions

Security fixes are made for the latest release only. vfsStream is in alpha, so there are no maintenance branches.

## Reporting a vulnerability

Please do not report vulnerabilities in public issues. Report them privately through
[GitHub's vulnerability reporting](https://github.com/AlexejLeinweber/vfsStream/security/advisories/new)
instead, with the affected version, the steps to reproduce and the impact you expect.

You will get an answer within 14 days. Once a fix is released, the vulnerability is published as a GitHub
security advisory, crediting you unless you prefer otherwise.

vfsStream is meant for tests and does not protect the real file system: code running in a test with vfsStream
can access everything the PHP process can. Reports about that are not vulnerabilities.
