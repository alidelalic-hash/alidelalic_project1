<?php

header('Content-Type: application/json; charset=utf-8');

$schemas = [
    'User' => [
        'type' => 'object',
        'required' => ['name', 'role', 'username'],
        'properties' => [
            'id' => ['type' => 'integer'],
            'name' => ['type' => 'string'],
            'role' => ['type' => 'string', 'enum' => ['admin', 'member']],
            'username' => ['type' => 'string'],
            'created_at' => ['type' => 'string']
        ]
    ],
    'Friendship' => [
        'type' => 'object',
        'required' => ['user_Id_1', 'user_Id_2', 'status'],
        'properties' => [
            'relation_id' => ['type' => 'integer'],
            'user_Id_1' => ['type' => 'integer'],
            'user_Id_2' => ['type' => 'integer'],
            'status' => ['type' => 'string', 'enum' => ['pending', 'accepted', 'blocked']]
        ]
    ],
    'Post' => [
        'type' => 'object',
        'required' => ['title', 'body', 'user_id', 'status'],
        'properties' => [
            'id' => ['type' => 'integer'],
            'title' => ['type' => 'string'],
            'body' => ['type' => 'string'],
            'user_id' => ['type' => 'integer'],
            'status' => ['type' => 'string', 'enum' => ['draft', 'published', 'archived']],
            'created_at' => ['type' => 'string']
        ]
    ],
    'Template' => [
        'type' => 'object',
        'required' => ['name'],
        'properties' => ['id' => ['type' => 'integer'], 'name' => ['type' => 'string'], 'description' => ['type' => 'string']]
    ],
    'Style' => [
        'type' => 'object',
        'required' => ['name'],
        'properties' => ['id' => ['type' => 'integer'], 'name' => ['type' => 'string'], 'description' => ['type' => 'string']]
    ],
    'TemplateStyle' => [
        'type' => 'object',
        'required' => ['temp_id', 'style_id'],
        'properties' => [
            'id' => ['type' => 'integer'],
            'temp_id' => ['type' => 'integer'],
            'style_id' => ['type' => 'integer']
        ]
    ],
    'Error' => [
        'type' => 'object',
        'properties' => ['error' => ['type' => 'string']]
    ],
    'Cv' => [
        'type' => 'object',
        'required' => ['name', 'status', 'created_by_user_Id'],
        'properties' => [
            'id' => ['type' => 'integer'],
            'name' => ['type' => 'string'],
            'status' => ['type' => 'string', 'enum' => ['draft', 'completed', 'shared']],
            'created_at' => ['type' => 'string'],
            'created_by_user_Id' => ['type' => 'integer'],
            'temp_id' => ['type' => 'integer', 'nullable' => true]
        ]
    ]
];

$entities = [
    'users' => ['User', 'id'],
    'friendships' => ['Friendship', 'relation_id'],
    'posts' => ['Post', 'id'],
    'templates' => ['Template', 'id'],
    'styles' => ['Style', 'id'],
    'cvs' => ['Cv', 'id'],
    'template-styles' => ['TemplateStyle', 'id']
];

$paths = [];
$tags = [];
foreach ($entities as $name => $entity) {
    [$schema, $parameterName] = $entity;
    $tags[] = ['name' => ucfirst($name)];
    $paths['/api/v1/' . $name] = [
        'get' => ['tags' => [ucfirst($name)], 'summary' => 'List ' . $name, 'security' => [['bearerAuth' => []]], 'responses' => ['200' => ['$ref' => '#/components/responses/SuccessList'], '401' => ['$ref' => '#/components/responses/Unauthorized'], '500' => ['$ref' => '#/components/responses/ServerError']]],
        'post' => ['tags' => [ucfirst($name)], 'summary' => 'Create ' . rtrim($name, 's'), 'security' => [['bearerAuth' => []]], 'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/' . $schema]]]], 'responses' => ['201' => ['$ref' => '#/components/responses/SuccessRecord'], '400' => ['$ref' => '#/components/responses/BadRequest'], '401' => ['$ref' => '#/components/responses/Unauthorized'], '403' => ['$ref' => '#/components/responses/Forbidden'], '500' => ['$ref' => '#/components/responses/ServerError']]]
    ];
    $paths['/api/v1/' . $name . '/{' . $parameterName . '}'] = [
        'get' => ['tags' => [ucfirst($name)], 'summary' => 'Get ' . rtrim($name, 's'), 'security' => [['bearerAuth' => []]], 'parameters' => [['name' => $parameterName, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]], 'responses' => ['200' => ['$ref' => '#/components/responses/SuccessRecord'], '400' => ['$ref' => '#/components/responses/BadRequest'], '401' => ['$ref' => '#/components/responses/Unauthorized'], '404' => ['$ref' => '#/components/responses/NotFound'], '500' => ['$ref' => '#/components/responses/ServerError']]],
        'put' => ['tags' => [ucfirst($name)], 'summary' => 'Update ' . rtrim($name, 's'), 'security' => [['bearerAuth' => []]], 'parameters' => [['name' => $parameterName, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]], 'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/' . $schema]]]], 'responses' => ['200' => ['$ref' => '#/components/responses/SuccessRecord'], '400' => ['$ref' => '#/components/responses/BadRequest'], '401' => ['$ref' => '#/components/responses/Unauthorized'], '403' => ['$ref' => '#/components/responses/Forbidden'], '404' => ['$ref' => '#/components/responses/NotFound'], '500' => ['$ref' => '#/components/responses/ServerError']]],
        'delete' => ['tags' => [ucfirst($name)], 'summary' => 'Delete ' . rtrim($name, 's'), 'security' => [['bearerAuth' => []]], 'parameters' => [['name' => $parameterName, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]], 'responses' => ['200' => ['$ref' => '#/components/responses/Deleted'], '400' => ['$ref' => '#/components/responses/BadRequest'], '401' => ['$ref' => '#/components/responses/Unauthorized'], '403' => ['$ref' => '#/components/responses/Forbidden'], '404' => ['$ref' => '#/components/responses/NotFound'], '500' => ['$ref' => '#/components/responses/ServerError']]]
    ];
}

$tags[] = ['name' => 'Authentication'];
$paths['/api/v1/auth/register'] = [
   'post' => [
       'tags' => ['Authentication'],
       'summary' => 'Register a member account',
       'responses' => [
           '201' => ['$ref' => '#/components/responses/SuccessRecord'],
           '400' => ['$ref' => '#/components/responses/BadRequest'],
           '500' => ['$ref' => '#/components/responses/ServerError']
       ]
   ]
];
$paths['/api/v1/auth/login'] = [
   'post' => [
       'tags' => ['Authentication'],
       'summary' => 'Log in and receive a JWT',
       'responses' => [
           '200' => ['$ref' => '#/components/responses/SuccessRecord'],
           '400' => ['$ref' => '#/components/responses/BadRequest'],
           '500' => ['$ref' => '#/components/responses/ServerError']
       ]
   ]
];
$paths['/api/v1/auth/me'] = [
   'get' => [
       'tags' => ['Authentication'],
       'summary' => 'Get the authenticated user',
       'security' => [['bearerAuth' => []]],
       'responses' => [
           '200' => ['$ref' => '#/components/responses/SuccessRecord'],
           '401' => ['$ref' => '#/components/responses/Unauthorized']
       ]
   ]
];
$paths['/api/v1/auth/logout'] = [
   'post' => [
       'tags' => ['Authentication'],
       'summary' => 'Log out the JWT session',
       'security' => [['bearerAuth' => []]],
       'responses' => [
           '200' => ['description' => 'Logout acknowledged'],
           '401' => ['$ref' => '#/components/responses/Unauthorized']
       ]
   ]
];

$tags[] = ['name' => 'GitHub'];
$paths['/api/v1/github/profile'] = [
    'get' => [
        'tags' => ['GitHub'],
        'summary' => 'Get a public GitHub profile',
        'security' => [['bearerAuth' => []]],
        'parameters' => [['name' => 'username', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']]],
        'responses' => [
            '200' => ['$ref' => '#/components/responses/SuccessRecord'],
            '400' => ['$ref' => '#/components/responses/BadRequest'],
            '401' => ['$ref' => '#/components/responses/Unauthorized'],
            '404' => ['$ref' => '#/components/responses/NotFound'],
            '429' => ['$ref' => '#/components/responses/ServerError'],
            '502' => ['$ref' => '#/components/responses/ServerError']
        ]
    ]
];
$paths['/api/v1/github/repos'] = [
    'get' => [
        'tags' => ['GitHub'],
        'summary' => 'Get public GitHub repositories',
        'security' => [['bearerAuth' => []]],
        'parameters' => [['name' => 'username', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']]],
        'responses' => [
            '200' => ['$ref' => '#/components/responses/SuccessList'],
            '400' => ['$ref' => '#/components/responses/BadRequest'],
            '401' => ['$ref' => '#/components/responses/Unauthorized'],
            '404' => ['$ref' => '#/components/responses/NotFound'],
            '429' => ['$ref' => '#/components/responses/ServerError'],
            '502' => ['$ref' => '#/components/responses/ServerError']
        ]
    ]
];

$tags[] = ['name' => 'Profiles'];
$paths['/api/v1/me/profile'] = [
    'put' => [
        'tags' => ['Profiles'],
        'summary' => 'Update the authenticated profile',
        'security' => [['bearerAuth' => []]],
        'responses' => [
            '200' => ['$ref' => '#/components/responses/SuccessRecord'],
            '400' => ['$ref' => '#/components/responses/BadRequest'],
            '401' => ['$ref' => '#/components/responses/Unauthorized']
        ]
    ]
];
$paths['/api/v1/users/search'] = [
    'get' => [
        'tags' => ['Profiles'],
        'summary' => 'Search users',
        'security' => [['bearerAuth' => []]],
        'parameters' => [['name' => 'q', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']]],
        'responses' => ['200' => ['$ref' => '#/components/responses/SuccessList'], '400' => ['$ref' => '#/components/responses/BadRequest'], '401' => ['$ref' => '#/components/responses/Unauthorized']]
    ]
];
$paths['/api/v1/users/{id}/profile'] = [
    'get' => [
        'tags' => ['Profiles'],
        'summary' => 'Get a public profile',
        'security' => [['bearerAuth' => []]],
        'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
        'responses' => ['200' => ['$ref' => '#/components/responses/SuccessRecord'], '401' => ['$ref' => '#/components/responses/Unauthorized'], '404' => ['$ref' => '#/components/responses/NotFound']]
    ]
];

$tags[] = ['name' => 'CVs'];
$paths['/api/v1/feed'] = [
    'get' => [
        'tags' => ['CVs'],
        'summary' => 'Get published CV posts',
        'security' => [['bearerAuth' => []]],
        'parameters' => [
            ['name' => 'page', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer']],
            ['name' => 'author_id', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer']]
        ],
        'responses' => ['200' => ['$ref' => '#/components/responses/SuccessRecord'], '401' => ['$ref' => '#/components/responses/Unauthorized']]
    ]
];
$paths['/api/v1/cvs/{id}/publish'] = [
    'post' => [
        'tags' => ['CVs'],
        'summary' => 'Publish a CV',
        'security' => [['bearerAuth' => []]],
        'responses' => ['200' => ['$ref' => '#/components/responses/SuccessRecord'], '403' => ['$ref' => '#/components/responses/Forbidden'], '404' => ['$ref' => '#/components/responses/NotFound']]
    ],
    'delete' => [
        'tags' => ['CVs'],
        'summary' => 'Unpublish a CV',
        'security' => [['bearerAuth' => []]],
        'responses' => ['200' => ['$ref' => '#/components/responses/Deleted'], '403' => ['$ref' => '#/components/responses/Forbidden'], '404' => ['$ref' => '#/components/responses/NotFound']]
    ]
];

$tags[] = ['name' => 'Friendships'];
$paths['/api/v1/me/friends'] = [
    'get' => [
        'tags' => ['Friendships'],
        'summary' => 'Get friend lists',
        'security' => [['bearerAuth' => []]],
        'responses' => ['200' => ['$ref' => '#/components/responses/SuccessRecord'], '401' => ['$ref' => '#/components/responses/Unauthorized']]
    ],
    'post' => [
        'tags' => ['Friendships'],
        'summary' => 'Send a friend request',
        'security' => [['bearerAuth' => []]],
        'responses' => ['201' => ['$ref' => '#/components/responses/SuccessRecord'], '400' => ['$ref' => '#/components/responses/BadRequest'], '401' => ['$ref' => '#/components/responses/Unauthorized']]
    ]
];

$document = [
    'openapi' => '3.0.3',
    'info' => ['title' => 'CVer API', 'description' => 'CRUD API for CVer database entities.', 'version' => '1.0.0'],
    'servers' => [['url' => '../../../']],
    'tags' => $tags,
    'paths' => $paths,
    'components' => [
        'schemas' => $schemas,
        'securitySchemes' => [
            'bearerAuth' => [
                'type' => 'http',
                'scheme' => 'bearer',
                'bearerFormat' => 'JWT'
            ]
        ],
        'responses' => [
            'SuccessList' => ['description' => 'Successful list response', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['data' => ['type' => 'array', 'items' => ['type' => 'object']]]]]]],
            'SuccessRecord' => ['description' => 'Successful record response', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['data' => ['type' => 'object']]]]]],
            'BadRequest' => ['description' => 'Invalid request body or field value', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            'Unauthorized' => ['description' => 'Missing, invalid, or expired JWT', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            'Forbidden' => ['description' => 'Admin role required', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            'NotFound' => ['description' => 'Record not found', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            'Deleted' => ['description' => 'Record deleted', 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['deleted' => ['type' => 'boolean']]]]]],
            'ServerError' => ['description' => 'Server or external API error', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]]
        ]
    ]
];

echo json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);