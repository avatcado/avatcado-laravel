# Security policy

Report suspected vulnerabilities privately to [hello@avatcado.com](mailto:hello@avatcado.com). Include the affected SDK, package, framework and PHP versions, impact and a minimal reproduction with synthetic data. Keep vulnerability reports out of public issues until a fix is available.

Use current security patches for your PHP runtime, framework and supported integration series. Keep API keys in the server environment or a secret store. Revoke exposed keys promptly. Exclude configuration dumps, raw exception traces, validation input, request URLs, headers and customer data from logs and support tickets. Enable `zend.exception_ignore_args` in production and limit access to framework caches and diagnostic tools.

Registration checks send the supplied numbers to the API. Apply authentication and rate limits to endpoints that opt in. Keep format checks local when sending customer input would be inappropriate.
