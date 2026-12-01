<?php

declare(strict_types=1);

namespace Application\Api;

use GraphQL\Type\Definition\ObjectType;

/**
 * Our API schema.
 */
class Schema extends \GraphQL\Type\Schema
{
    public function __construct()
    {
        $config = [
            'query' => fn () => ObjectType::assertObjectType(_types()->get(QueryType::class)),
            'mutation' => fn () => ObjectType::assertObjectType(_types()->get(MutationType::class)),
            'typeLoader' => fn (string $name) => _types()->loadType($name, 'Application\Model'),
        ];

        parent::__construct($config);
    }
}
