<?php

namespace App\GraphQL\Type;

use GraphQL\Type\Definition\Type;
use Rebing\GraphQL\Support\Type as GraphQLType;
use Rebing\GraphQL\Support\Facades\GraphQL;
use Illuminate\Support\Arr;

class VentePaginatedType extends GraphQLType
{
    protected $attributes = [
        'name' => 'ventespaginated'
    ];

   
    public function fields(): array
    {
        return [
            'metadata' => [
                'type' => GraphQL::type('Metadata'),
                'resolve' => function ($root) {
                    return Arr::except($root->toArray(), ['data']);
                }
            ],
            'data' => [
                'type' => Type::listOf(GraphQL::type('Vente')),
                'resolve' => function ($root)
                {
                    return $root;
                }
            ]
        ];
    }

}
