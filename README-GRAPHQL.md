# GraphQL status and migration

The experimental Conversations GraphQL adapter is retired. It was incomplete:
its schema did not parse, its operations had no resolvers, and it did not
implement conversation membership authorization. Earlier documentation described
capabilities that were not implemented. Do not publish a placeholder root schema
to make that endpoint respond.

The supported Conversations panel uses the REST API, including messages,
attachments, read receipts, reactions and typing indicators. These routes and
business integrations are unchanged by this correction.

## Package behavior

- Lighthouse is no longer a required dependency of Conversations.
- Conversations no longer registers a GraphQL adapter automatically.
- Package startup does not create, import or rewrite application GraphQL files.
- The old `GraphQLServiceProvider` class remains inert for compatibility with
  applications that registered it manually.
- Incomplete schema templates and their publishing tag have been removed.

An application can still maintain its own independently implemented GraphQL API.
Conversations does not disable that application's Lighthouse routes or configuration.
Do not remove Lighthouse if another application feature needs it.

## Updating an application that does not use GraphQL

After publishing and installing this package correction through the normal release
workflow, review whether Lighthouse is still required by another dependency.
Composer can remove it when no other package or application requires it; this
package does not uninstall dependencies at runtime.

If Lighthouse remains installed but the application does not use GraphQL, add the
following application configuration in `config/lighthouse.php`:

```php
<?php

return [
    'route' => false,
];
```

Refresh application configuration and route caches through the application's
normal deployment procedure. Existing caches can retain the old route until that
procedure is completed. Conversation data and migrations are unaffected.

Previously published GraphQL files are application-owned. They are not deleted
or modified automatically. Review them separately before removing anything.

## Future GraphQL integration

A future adapter would need an explicit opt-in, valid schemas and scalar types,
working resolvers, model field mapping, conversation and message authorization,
query cost limits, and tests proving both access denial and successful operations.
It is not part of the supported REST implementation.
