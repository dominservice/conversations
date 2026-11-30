<?php

namespace Dominservice\Conversations\GraphQL;

use Illuminate\Support\ServiceProvider;

/**
 * @deprecated The incomplete experimental GraphQL adapter has been retired.
 *
 * Kept as an inert compatibility provider for applications that registered it
 * manually. It does not publish schemas, change application files or routes,
 * or enable Lighthouse. Use the Conversations REST API.
 */
class GraphQLServiceProvider extends ServiceProvider {}
