<?php

declare(strict_types=1);

// Register the post types, taxonomies, roles and REST payloads. Each file below holds one part, and the
// order of these loads is the order the hooks register in.

require_once __DIR__.'/class.fad-post-types.php';
require_once __DIR__.'/class.fad-taxonomies-clinical.php';
require_once __DIR__.'/class.fad-taxonomies-academic.php';
require_once __DIR__.'/class.fad-taxonomies-directory.php';
require_once __DIR__.'/class.fad-roles-admin.php';
require_once __DIR__.'/class.fad-rest-provider.php';
require_once __DIR__.'/class.fad-rest-location.php';
require_once __DIR__.'/class.fad-rest-content.php';
require_once __DIR__.'/class.fad-rest-resource.php';
